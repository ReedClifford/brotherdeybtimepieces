<?php

use App\Downpayment;
use App\Inventory;
use App\OrderContact;
use App\OrderPayments;
use App\Sales;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

Route::view('/', 'store');
Route::view('/track', 'store');
Route::get('/transactions', fn () => DB::table('transaction_posts')->where('published', true)->orderByDesc('date')->orderByDesc('id')->get(['id', 'title', 'date', 'caption', 'photo', 'gallery', 'facebook_url']));
Route::get('/media', function (Request $request) {
    $path = $request->query('path');
    abort_unless(is_string($path) && preg_match('#\A(photos|highlights)/[a-zA-Z0-9]+\.(png|jpg|jpeg|webp)\z#', $path), 404);
    if (str_starts_with($path, 'photos/')) {
        abort_unless(Storage::exists($path), 404);

        return Storage::response($path);
    }
    $post = DB::table('transaction_posts')->where(function ($q) use ($path) {
        $q->where('photo', $path)->orWhereJsonContains('gallery', $path);
    })->first();
    abort_unless($post && ($post->published || Auth::user()?->can('manage-store')), 404);

    return Storage::response($path, null, ['Cache-Control' => 'private, no-store']);
});
Route::get('/watches/{id}', fn (int $id) => response()->view('store', [], DB::table('watches')->where('id', $id)->where('stock', '>', 0)->where('price', '>', 0)->exists() ? 200 : 404))->whereNumber('id');
Route::view('/deployed12292026', 'store');
Route::get('/catalog', fn () => DB::table('watches')->where('stock', '>', 0)->where('price', '>', 0)->get(['id', 'brand', 'model', 'price', 'details', 'photo', 'gallery', 'specifications', 'reference', 'condition', 'listing_type', 'limited_edition', 'discontinued_model', 'previous_price', 'collection']));
Route::get('/storefront/content', fn () => [
    'faqs' => DB::table('store_faqs')->where('published', true)->orderBy('sort_order')->orderBy('id')->get(['id', 'question', 'answer']),
    'socials' => DB::table('store_social_links')->where('id', 1)->first(['facebook', 'instagram', 'tiktok']),
]);
Route::post('/login', function (Request $r) {
    $r->validate(['email' => 'nullable|email|max:255', 'password' => 'required|string']);
    $email = Str::lower($r->input('email') ?: 'admin@store.local');
    abort_unless(Auth::attemptWhen(['email' => $email, 'password' => $r->password], fn ($user) => $user->can('manage-store')), 422, 'Incorrect email or password.');
    $r->session()->regenerate();

    return ['ok' => true];
})->middleware('throttle:6,1');
Route::post('/warranty', function (Request $request) {
    $request->validate(['code' => 'required|string|max:64']);
    $order = DB::table('orders')->where('code', strtoupper($request->code))
        ->first(['item', 'sold', 'expires', 'status', 'serial_number', 'customer']) ?? abort(404);
    $today = today()->toDateString();
    $coverage = match (true) {
        $order->status === 'Cancelled' => 'cancelled',
        ! $order->sold => 'pending',
        ! $order->expires => 'unconfirmed',
        $order->expires < $today => 'expired',
        default => 'active',
    };
    return response()->json([
        'item' => $order->item, 'start' => $order->sold, 'end' => $order->expires,
        'coverage' => $coverage, 'today' => $today, 'serial_number' => $order->serial_number, 'customer' => $order->customer,
    ])->header('Cache-Control', 'private, no-store');
})->middleware('throttle:20,1');

Route::post('/{lookup}', function (Request $r, string $lookup) {
    $r->validate(['code' => 'required|string|max:64']);

    $tracking = $lookup === 'preorder-status';
    $fields = ['direct_sale', 'item', 'code', 'ordered', 'price', 'status', 'sold', 'expires', 'deposit', 'deposit_date', 'dp_percent', 'dp_required'];
    if ($tracking) {
        $fields = [...$fields, 'id', 'customer', 'watch_id', 'watch_photo', 'eta', 'fulfillment_status', 'refund_amount', 'retained_amount'];
    }
    $order = DB::table('orders')->where('code', strtoupper($r->code))->when($tracking, fn ($q) => $q->where('direct_sale', false))->first($fields) ?? abort(404, 'No transaction found for this code.');
    if ($tracking) {
        $order->photo = $order->watch_photo ?? DB::table('watches')->where('id', $order->watch_id)->value('photo');
        if (str_starts_with($order->photo, 'preorders/')) {
            $order->photo = 'private';
        }
        $order->payments = OrderPayments::history($order->id);
        $order->balance = $order->status === 'Cancelled' ? 0 : $order->price - $order->payments->sum('amount');
        unset($order->id,$order->watch_id,$order->watch_photo);
    }

    return response()->json($order)->header('Cache-Control', 'private, no-store');
})->whereIn('lookup', ['lookup', 'preorder-status'])->middleware('throttle:20,1');

Route::post('/preorder-invoice', function (Request $r) {
    $r->validate(['code' => 'required|string|max:64']);
    $order = DB::table('orders')->where('code', strtoupper($r->code))
        ->where('direct_sale', false)->where('status', 'Paid')->whereNotNull('sold')
        ->first(['id', 'code', 'customer', 'item', 'price', 'ordered', 'sold', 'expires', 'serial_number']) ?? abort(404);
    $payments = OrderPayments::history($order->id);
    abort_unless($payments->sum('amount') === $order->price, 409, 'Payment total needs verification.');

    $pdf = new \Dompdf\Dompdf();
    $pdf->setPaper('A4');
    $pdf->loadHtml(view('invoice', compact('order', 'payments'))->render(), 'UTF-8');
    $pdf->render();

    return response($pdf->output(), 200, [
        'Content-Type' => 'application/pdf',
        'Content-Disposition' => 'attachment; filename="Invoice-'.$order->code.'.pdf"',
        'Cache-Control' => 'private, no-store',
    ]);
})->middleware('throttle:10,1');

Route::post('/preorder-photo', function (Request $r) {
    $r->validate(['code' => 'required|string|max:64']);
    $path = DB::table('orders')->where('code', strtoupper($r->code))->where('direct_sale', false)->value('watch_photo');
    abort_unless($path && str_starts_with($path, 'preorders/'), 404);

    return Storage::response($path, null, ['Cache-Control' => 'private, no-store']);
})->middleware('throttle:30,1');
Route::post('/order', function (Request $r) {
    $data = $r->validate(['watch_id' => 'required|integer', 'customer' => 'required|string|max:120', 'contact' => 'nullable|string|max:150']);
    $data['contact'] = OrderContact::normalize($data['contact'] ?? null);
    $r->validate(['request_key' => 'nullable|uuid', 'expected_price' => 'required|integer|min:1']);
    $r->validate(['terms' => 'accepted']);
    $data['terms_accepted_at'] = now();
    if ($r->hasAny(['deposit', 'dp_percent', 'watch_image', 'eta'])) {
        abort_unless(Auth::user()?->can('manage-store'), 403);
        $data += $r->validate(['eta' => 'nullable|date_format:Y-m-d|after_or_equal:today']);
    }

    return DB::transaction(function () use ($data, $r) {
        $key = $r->filled('request_key') ? hash('sha256', $r->request_key) : null;
        if ($key && ($prior = DB::table('orders')->where('request_key', $key)->first())) {
            abort_unless((int) $prior->watch_id === (int) $data['watch_id'] && $prior->contact === $data['contact'] && $prior->customer === $data['customer'], 409, 'This request key was already used. Start a new request.');
            return ['code' => $prior->code];
        }
        $w = DB::table('watches')->where('id', $data['watch_id'])->where('stock', '>', 0)->where('price', '>', 0)->where('listing_type', 'preorder')->lockForUpdate()->first() ?? abort(409, 'This watch is unavailable.');
        abort_if($r->filled('expected_price') && $r->integer('expected_price') !== $w->price, 409, 'The price changed. Refresh the watch details before placing an order.');
        $contactIdentity = OrderContact::identity($data['contact']);
        $fingerprint = $contactIdentity === null ? null : hash('sha256', $w->id.'|'.$contactIdentity);
        if ($contactIdentity !== null) {
            abort_if(DB::table('orders')->where('watch_id', $w->id)->where('direct_sale', false)->whereIn('status', ['Pending', 'Processing', 'Ready'])->pluck('contact')->contains(fn ($contact) => OrderContact::identity($contact) === $contactIdentity), 409, 'An active request already exists for this watch and contact. Use your tracking code or contact the store.');
        }
        $r->validate(['deposit' => 'prohibited']);
        if ($r->has('dp_percent')) {
            $data += Downpayment::requirement($r, $w->price);
        }
        $r->validate(['watch_image' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:4096']);
        $data['watch_photo'] = $r->hasFile('watch_image') ? $r->file('watch_image')->store('preorders') : $w->photo;
        abort_unless($data['watch_photo'], 500, 'Could not save watch photo.');
        $code = 'BD-'.strtoupper(Str::random(16));
        try {
            DB::table('orders')->insert($data + ['code' => $code, 'item' => "$w->brand $w->model", 'cost' => $w->cost, 'price' => $w->price, 'status' => 'Pending', 'ordered' => today()->toDateString(), 'request_key' => $key, 'active_fingerprint' => $fingerprint]);
        } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
            if ($r->hasFile('watch_image')) Storage::delete($data['watch_photo']);
            abort(409, 'A matching request already exists. Retry with the same request or contact the store.');
        }

        return ['code' => $code];
    });
})->middleware('throttle:15,1');

Route::middleware(['auth', 'can:manage-store'])->group(function () {
    Route::get('/storefront/manage', fn () => response()->json([
        'faqs' => DB::table('store_faqs')->orderBy('sort_order')->orderBy('id')->get(),
        'socials' => DB::table('store_social_links')->where('id', 1)->first(['facebook', 'instagram', 'tiktok']),
    ])->header('Cache-Control', 'private, no-store'));
    Route::post('/storefront/socials', function (Request $r) {
        $rules = [];
        foreach (['facebook' => ['facebook.com', 'fb.com'], 'instagram' => ['instagram.com'], 'tiktok' => ['tiktok.com']] as $platform => $domains) {
            $rules[$platform] = ['present', 'nullable', 'string', 'max:2048', 'url:https', function ($attribute, $value, $fail) use ($domains) {
                $host = strtolower(parse_url($value, PHP_URL_HOST) ?? '');
                foreach ($domains as $domain) {
                    if ($host === $domain || str_ends_with($host, '.'.$domain)) return;
                }
                $fail('Enter a valid '.$attribute.' profile link.');
            }];
        }
        DB::table('store_social_links')->updateOrInsert(['id' => 1], $r->validate($rules));
        return ['ok' => true];
    });
    Route::post('/storefront/faq', function (Request $r) {
        $data = $r->validate(['id' => 'nullable|integer|exists:store_faqs,id', 'question' => 'required|string|max:255', 'answer' => 'required|string|max:5000', 'sort_order' => 'required|integer|min:0|max:9999', 'published' => 'required|boolean']);
        $id = $data['id'] ?? null;
        unset($data['id']);
        if ($id) DB::table('store_faqs')->where('id', $id)->update($data);
        else $id = DB::table('store_faqs')->insertGetId($data);
        return ['id' => $id];
    });
    Route::delete('/storefront/faq/{id}', function (int $id) {
        abort_unless(DB::table('store_faqs')->where('id', $id)->delete(), 404);
        return ['ok' => true];
    })->whereNumber('id');
    Route::post('/sell', function (Request $r) {
        $data = $r->validate(['watch_id' => 'required|integer', 'price' => 'required|integer|min:1|max:999999999', 'customer' => 'nullable|string|max:120', 'contact' => 'nullable|string|max:150', 'expected_stock' => 'required|integer|min:1', 'expected_version' => 'nullable|integer|min:1', 'accept_loss' => 'nullable|boolean', 'serial_number' => 'nullable|string|max:100']);
        if (!empty($data['contact'])) $data['contact'] = OrderContact::normalize($data['contact']);

        return DB::transaction(function () use ($data) {
            $w = DB::table('watches')->where('id', $data['watch_id'])->lockForUpdate()->first() ?? abort(404);
            abort_unless($w->listing_type === 'in_stock', 409, 'Only on-hand watches can be recorded as a direct sale.');
            abort_if($data['price'] < $w->cost && empty($data['accept_loss']), 422, 'Confirm that the sale price is below unit cost.');
            $code = 'BD-'.strtoupper(Str::random(16));
            $saleId = DB::table('orders')->insertGetId(['watch_id' => $w->id, 'item' => "$w->brand $w->model", 'sale_reference' => $w->reference, 'code' => $code, 'customer' => $data['customer'] ?? 'Walk-in customer', 'contact' => $data['contact'] ?? '-', 'cost' => $w->cost, 'price' => $data['price'], 'serial_number' => $data['serial_number'] ?? null, 'direct_sale' => true, 'status' => 'Paid', 'fulfillment_status' => 'Handed over', 'ordered' => today()->toDateString(), 'sold' => today()->toDateString(), 'expires' => today()->addYearNoOverflow()->toDateString()]);
            Inventory::change($w->id, -1, 'Direct sale', $saleId, $data['expected_version'] ?? null, $data['expected_stock']);

            OrderPayments::record($saleId, 'Full payment', $data['price']);

            return ['code' => $code];
        });
    });
    Route::post('/sales/supplier', fn (Request $r) => Sales::supplier($r));
    Route::post('/sales/{id}/edit', fn (Request $r, int $id) => Sales::edit($r, $id))->whereNumber('id');
    Route::post('/logout', function (Request $r) {
        Auth::logout();
        $r->session()->invalidate();

        return ['ok' => true];
    });
    Route::get('/invoice/{id}', function (int $id) {
        $order = DB::table('orders')->where('id', $id)->where('status', 'Paid')->whereNotNull('sold')->first(['code', 'customer', 'contact', 'item', 'price', 'ordered', 'sold', 'expires', 'status', 'serial_number']) ?? abort(404);
        $order->payments = OrderPayments::history($id);
        abort_unless($order->payments->sum('amount') === $order->price, 409, 'Verify payment totals before issuing this invoice.');

        return response()->json($order)->header('Cache-Control', 'private, no-store');
    });
    Route::get('/records', fn () => response()->json(['posts' => DB::table('transaction_posts')->orderByDesc('date')->orderByDesc('id')->get(), 'watches' => DB::table('watches')->get(), 'orders' => OrderPayments::orders(), 'expenses' => DB::table('expenses')->orderByDesc('date')->get(), 'permissions' => ['dashboard' => Auth::user()->can('view-dashboard')]])->header('Cache-Control', 'private, no-store'));
    Route::get('/dashboard/records', fn () => response()->json([
        'watches' => DB::table('watches')->get(),
        'orders' => OrderPayments::orders(),
        'expenses' => DB::table('expenses')->orderByDesc('date')->get(),
    ])->header('Cache-Control', 'private, no-store'))->middleware('can:view-dashboard');
    Route::get('/stock-history/{id}', fn (int $id) => response()->json(DB::table('stock_movements')->where('watch_id', $id)->orderByDesc('id')->get())->header('Cache-Control', 'private, no-store'));
    Route::post('/stock/{id}', function (Request $r, int $id) {
        $d = $r->validate(['quantity' => 'required|integer|not_in:0|min:-999999999|max:999999999', 'reason' => 'required|string|max:150', 'expected_version' => 'required|integer|min:1']);
        DB::transaction(fn () => Inventory::change($id, $d['quantity'], $d['reason'], null, $d['expected_version']));
    });
    Route::post('/{resource}', function (Request $r, string $resource) {
        $post = $resource === 'transaction-post';
        $table = $post ? 'transaction_posts' : 'watches';
        $n = 'required|integer|min:0|max:999999999';
        $s = 'required|string|max:150';
        $d = $post ? $r->validate(['title' => $s, 'caption' => 'required|string|max:1500', 'date' => 'required|date_format:Y-m-d', 'published' => 'required|boolean']) : $r->validate(['brand' => $s, 'model' => $s, 'details' => $s, 'price' => 'required|integer|min:1|max:999999999', 'cost' => $n, 'reference' => 'nullable|string|max:100', 'condition' => 'nullable|in:New,Like new,Pre-owned,Vintage', 'listing_type' => 'sometimes|required|in:in_stock,preorder', 'stock' => $r->filled('id') ? 'prohibited' : $n, 'expected_version' => $r->filled('id') ? 'required|integer|min:1' : 'nullable|integer']);
        if ($post) {
            $d += $r->validate(['facebook_url' => ['nullable', 'string', 'max:2048', 'url:http,https', function ($attribute, $value, $fail) {
                $host = strtolower(parse_url($value, PHP_URL_HOST) ?? '');
                if (!in_array($host, ['facebook.com', 'fb.com', 'fb.watch'], true) && !str_ends_with($host, '.facebook.com') && !str_ends_with($host, '.fb.com')) {
                    $fail('Enter a valid Facebook post link.');
                }
            }]]);
        } else {
            $d += $r->validate(['limited_edition' => 'sometimes|boolean', 'discontinued_model' => 'sometimes|boolean', 'collection' => 'sometimes|nullable|in:men,ladies,unisex', 'consigned' => 'sometimes|boolean']);
            if ($r->boolean('discontinued_model')) {
                $d['limited_edition'] = false;
            } elseif ($r->boolean('limited_edition')) {
                $d['discontinued_model'] = false;
            }
        }
        $expectedVersion = isset($d['expected_version']) ? (int) $d['expected_version'] : null;
        unset($d['expected_version']);
        $rules = 'image|mimes:png,jpg,jpeg,webp|max:4096';
        $r->validate([
            'id' => "nullable|integer|exists:$table,id",
            'specifications' => 'nullable|string|max:2000',
            'images' => 'array|max:10', 'images.*' => $rules,
            'image' => 'nullable|'.$rules,
            'layout' => 'nullable|string|max:3000|json',
        ]);
        $old = $r->id ? DB::table($table)->find($r->id) : null;
        if (!$post && $old) abort_unless((int) $old->version === $expectedVersion, 409, 'Inventory changed. Refresh before editing.');
        $existing = $old ? [$old->photo, ...json_decode($old->gallery ?? '[]', true)] : [];
        $files = $r->file('images', []);
        if ($r->hasFile('image')) {
            $files = [$r->file('image')];
        }
        $layout = $r->filled('layout') ? json_decode($r->layout, true) : ($files ? array_keys($files) : $existing);
        abort_unless(is_array($layout) && array_is_list($layout) && count($layout) >= 1 && count($layout) <= 10, 422, 'Select 1 to 10 photos.');
        foreach ($layout as $ref) {
            abort_unless(is_int($ref) ? isset($files[$ref]) : in_array($ref, $existing, true), 422, 'Invalid image selection. Reload and try again.');
        }
        $paths = [];
        try {
            $photos = [];
            foreach ($layout as $ref) {
                if (is_int($ref)) {
                    $path = $files[$ref]->store($post ? 'highlights' : 'photos');
                    abort_unless($path, 500, 'Unable to store photo.');
                    $paths[] = $path;
                    $photos[] = $path;
                } else {
                    $photos[] = $ref;
                }
            }
            $d['photo'] = array_shift($photos);
            $d['gallery'] = json_encode($photos, JSON_UNESCAPED_SLASHES);
            if (! $post && $r->has('specifications')) {
                $d['specifications'] = $r->input('specifications');
            }
            DB::transaction(function () use ($old, $table, $d, $post, $expectedVersion) {
                if ($old) {
                    $q = DB::table($table)->where('id', $old->id);
                    if (!$post) {
                        if ((int) $d['price'] !== (int) $old->price) {
                            $d['previous_price'] = $old->price > 0 ? $old->price : null;
                        }
                        abort_unless($q->where('version', $expectedVersion)->update($d + ['version' => $expectedVersion + 1]), 409, 'Inventory changed. Refresh before editing.');
                    } else $q->update($d);
                } else {
                    $id = DB::table($table)->insertGetId($d);
                    if (!$post) Inventory::record($id, $d['stock'], $d['stock'], 'Initial stock');
                }
            });
        } catch (Throwable $e) {
            if ($paths) {
                Storage::delete($paths);
            }
            throw $e;
        }
    })->whereIn('resource', ['watch', 'transaction-post']);
    Route::post('/expense', function (Request $r) {
        DB::table('expenses')->insert($r->validate(['date' => 'required|date_format:Y-m-d', 'description' => 'required|string|max:150', 'amount' => 'required|integer|min:1|max:999999999']));
    });
    Route::post('/manage/{id}', function (Request $r, int $id) {
        $r->validate(['action' => 'required|in:Paid,Cancelled,Warranty,Proof,Deposit,Ready,SetDP,Payment,ETA,HandedOver,Reconcile']);
        DB::transaction(function () use ($r, $id) {
            $q = DB::table('orders')->where('id', $id);
            $o = $q->lockForUpdate()->first() ?? abort(404);
            if ($r->action === 'ETA') {
                abort_if($o->direct_sale || $o->status === 'Cancelled', 409, 'ETA is only available for non-cancelled pre-orders.');
                $q->update($r->validate(['eta' => 'present|nullable|date_format:Y-m-d|after_or_equal:'.$o->ordered]));
                return;
            }
            if ($r->action === 'Proof') {
                $r->validate(['image' => 'required|image|mimes:png,jpg,jpeg,webp|max:4096']);
                $q->update(['proof' => $r->file('image')->store('proofs')]);

                return;
            }
            if ($r->action === 'Warranty') {
                abort_unless($o->sold, 409);
                $details = $r->validate(['expires' => 'sometimes|required|date_format:Y-m-d|after_or_equal:'.$o->sold, 'serial_number' => 'sometimes|nullable|string|max:100']);
                abort_if(!$details, 422, 'Provide a warranty expiry or serial number.');
                $q->update($details + ['sale_version' => $o->sale_version + 1]);

                return;
            }
            if ($r->action === 'HandedOver') {
                abort_unless(!$o->direct_sale && $o->status === 'Paid' && $o->fulfillment_status === 'Ready', 409, 'Full payment and ready status are required before handover.');
                $q->update(['fulfillment_status' => 'Handed over']);
                return;
            }
            if ($r->action === 'Ready' && $o->status === 'Paid') {
                abort_unless(!$o->direct_sale && $o->fulfillment_status === 'Awaiting arrival', 409, 'This order is already ready or handed over.');
                $q->update(['fulfillment_status' => 'Ready']);
                return;
            }
            if ($r->action === 'Cancelled' || $r->action === 'Reconcile') {
                $reconcile = $r->action === 'Reconcile';
                abort_unless($reconcile ? ($o->status === 'Cancelled' && $o->refund_amount === null) : in_array($o->status, ['Pending', 'Processing', 'Ready'], true), 409, 'Cancellation already processed or unavailable.');
                $received = OrderPayments::history($id)->sum('amount');
                $settlement = $r->validate(['refund_amount' => ($received ? 'required' : 'nullable').'|integer|min:0|max:'.$received, 'cancellation_reason' => ($received ? 'required' : 'nullable').'|string|max:500']);
                $refund = (int) ($settlement['refund_amount'] ?? 0);
                if (!$reconcile && $o->deposit) Inventory::change($o->watch_id, 1, 'Pre-order cancelled', $id);
                $q->update(['status' => 'Cancelled', 'fulfillment_status' => 'Cancelled', 'active_fingerprint' => null, 'refund_amount' => $refund, 'retained_amount' => $received - $refund, 'cancellation_reason' => $settlement['cancellation_reason'] ?? 'Cancelled by administrator']);
                return;
            }
            abort_unless(in_array($o->status, ['Pending', 'Processing', 'Ready'], true), 409, 'Order already processed.');
            if ($r->action === 'SetDP') {
                abort_unless($o->status === 'Pending' && ! $o->direct_sale, 409);
                $q->update(Downpayment::requirement($r, $o->price));

                return;
            }
            if ($r->action === 'Deposit') {
                abort_unless($o->status === 'Pending', 409, 'Downpayment already recorded.');
                $r->validate(['deposit' => 'required|integer|min:'.($o->dp_required ?? 1).'|max:'.($o->price - 1)]);
                Inventory::change($o->watch_id, -1, 'Pre-order reserved', $id);
                OrderPayments::record($id, 'Downpayment', $r->integer('deposit'));
                $q->update(['deposit' => $r->deposit, 'deposit_date' => today()->toDateString(), 'status' => 'Processing']);

                return;
            }
            if ($r->action === 'Ready') {
                abort_unless($o->status === 'Processing', 409, 'Record the downpayment first.');
            }
            $d = ['status' => $r->action];
            if ($r->action === 'Ready') $d['fulfillment_status'] = 'Ready';
            if (in_array($r->action, ['Paid', 'Payment'], true)) {
                $balance = $o->price - OrderPayments::history($id)->sum('amount');
                abort_unless($balance > 0, 409, 'No balance remaining.');
                if ($r->action === 'Payment') {
                    abort_unless($o->deposit > 0, 409, 'Record the downpayment first.');
                    $r->validate(['amount' => 'required|integer|min:1|max:'.$balance, 'expected_balance' => 'required|integer']);
                }
                if ($r->has('expected_balance')) {
                    abort_unless($r->integer('expected_balance') === $balance, 409, 'Balance changed. Refresh before recording payment.');
                }
                $amount = $r->action === 'Paid' ? $balance : $r->integer('amount');
                if ($amount < $balance) {
                    OrderPayments::record($id, 'Installment', $amount);

                    return;
                }
                OrderPayments::record($id, $o->deposit ? 'Final payment' : 'Full payment', $amount);
                $d['status'] = 'Paid';
                if (! $o->deposit) {
                    Inventory::change($o->watch_id, -1, 'Pre-order paid', $id);
                }
                $d += ['sold' => today()->toDateString(), 'expires' => today()->addYearNoOverflow()->toDateString(), 'active_fingerprint' => null];
            }
            $q->update($d);
        });
    });
    Route::get('/proof/{id}', function (int $id) {
        $p = DB::table('orders')->where('id', $id)->value('proof') ?? abort(404);

        return Storage::response($p, null, ['Cache-Control' => 'private, no-store']);
    });
});
Route::get('/photos/{name}', fn (string $name) => Storage::response("photos/$name"))->where('name','[a-zA-Z0-9]+\.(png|jpg|jpeg|webp)');
