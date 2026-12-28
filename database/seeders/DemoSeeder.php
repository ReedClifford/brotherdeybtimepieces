<?php

namespace Database\Seeders;

use App\Inventory;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $db = config('database.connections.mysql');
        if (!app()->environment('demo') || config('database.default') !== 'mysql' ||
            ($db['database'] ?? '') !== 'brotherdeyb_demo' ||
            !in_array($db['host'] ?? '', ['127.0.0.1', 'localhost'], true) ||
            !empty($db['url']) || !empty($db['unix_socket'])) {
            throw new \RuntimeException('Demo seeder can only write to the local MySQL brotherdeyb_demo database in demo mode.');
        }
        if (DB::table('watches')->exists() || DB::table('orders')->exists() || DB::table('users')->exists()) {
            $this->command?->warn('Demo database already contains records. Existing presentation data preserved.');
            return;
        }
        // The first five use existing project illustrations; the remaining
        // models have original unbranded, illustrative catalogue photography.
        $models = [
            ['Rolex','Submariner Date','41 mm','Oystersteel','Automatic','126610LN',685000,'Pre-owned','grid0'],
            ['Omega','Speedmaster Professional','42 mm','Stainless steel','Manual wind','310.30.42.50.01.001',345000,'Like new','grid1'],
            ['Cartier','Santos de Cartier','35 mm','Stainless steel','Automatic','WSSA0029',410000,'Pre-owned','grid2'],
            ['Grand Seiko','Snowflake','41 mm','Titanium','Spring Drive','SBGA211',295000,'Like new','grid3'],
            ['Seiko','5 Sports GMT','42.5 mm','Stainless steel','Automatic','SSK001',24500,'New','sequence/001.jpg'],
        ];
        $sample = [
            ['Dive','Black Dial Diver',40,'Stainless steel','Automatic',24500],
            ['Dive','Ocean Blue Diver',42,'Stainless steel','Automatic',26500],
            ['Dive','Forest Green Diver',40,'Stainless steel','Automatic',28500],
            ['Dive','Arctic White Sport',39,'Stainless steel','Quartz',18900],
            ['Dive','Burgundy Diver',41,'Stainless steel','Automatic',31500],
            ['Dress','Silver Classic',38,'Leather strap','Automatic',19500],
            ['Dress','Champagne Gold',39,'Leather strap','Quartz',16800],
            ['Dress','Midnight Blue',40,'Leather strap','Automatic',22500],
            ['Dress','Roman Rectangular',28,'Leather strap','Quartz',14500],
            ['Dress','Rose Gold Oval',27,'Leather strap','Quartz',15900],
            ['Chronograph','Black Racing Chronograph',42,'Stainless steel','Quartz',28500],
            ['Chronograph','Panda Chronograph',41,'Stainless steel','Quartz',29500],
            ['Chronograph','Ice Blue Chronograph',40,'Stainless steel','Quartz',30500],
            ['Chronograph','Salmon Chronograph',40,'Stainless steel','Quartz',31500],
            ['Chronograph','Bronze Dial Chronograph',42,'Stainless steel','Automatic',48500],
            ['Sport','Silver Integrated',35,'Stainless steel','Quartz',18500],
            ['Sport','Navy Integrated',40,'Stainless steel','Automatic',28500],
            ['Sport','Green Integrated',40,'Stainless steel','Automatic',29500],
            ['Sport','Frost Dial Integrated',35,'Stainless steel','Automatic',32500],
            ['Sport','Black Integrated',40,'Stainless steel','Automatic',27500],
            ['Field','Cream Field',38,'Canvas strap','Automatic',17500],
            ['Field','Black Field',39,'Leather strap','Automatic',18500],
            ['Field','Titanium Grey Sport',40,'Titanium','Quartz',22500],
            ['Field','Two-Tone Bezel GMT',41,'Stainless steel','Automatic',32000],
            ['Field','Black & Gold Classic',38,'Leather strap','Quartz',16500],
        ];
        foreach ($sample as $i => [$collection,$model,$size,$material,$movement,$price]) {
            $models[] = ['Demo '.$collection,$model,$size.' mm',$material,$movement,'DEMO-'.str_pad($i+1,3,'0',STR_PAD_LEFT),$price,['New','Like new','Pre-owned','New'][$i%4],'demo'.$i];
        }
        DB::transaction(function () use ($models) {
            $admin = new User(['name'=>'Presentation administrator','email'=>'admin@store.local','password'=>'BrotherDeybDemo2026!']);
            $admin->is_admin = true;
            $admin->save();
            $ids = [];
            foreach ($models as $i => [$brand,$model,$size,$material,$movement,$reference,$price,$condition,$photo]) {
                // Reserve additional units on watches used in sample orders.
                $stock = $i < 12 ? 3 + $i%3 : 1 + $i%4;
                $id = DB::table('watches')->insertGetId([
                    'brand'=>$brand,'model'=>$model,'details'=>$size.' · '.$material,'reference'=>$reference,
                    'condition'=>$condition,'price'=>$price,'cost'=>(int)round($price*(.72+($i%4)*.035)/100)*100,
                    'stock'=>$stock,'photo'=>$photo,'gallery'=>'[]','specifications'=>"Movement: ".$movement."\nCase size: ".$size."\nMaterial: ".$material,
                ]);
                Inventory::record($id,$stock,$stock,'Presentation opening stock');
                $ids[] = $id;
            }
            $createOrder = function ($idx,$status,$ordered,$sold=null,$deposit=0,$eta=null,$direct=false,$fulfillment='Awaiting arrival') use ($ids) {
                $w=DB::table('watches')->find($ids[$idx]);
                $serial=DB::table('orders')->count()+1;
                $code='BD-DEMO'.str_pad($serial,12,'0',STR_PAD_LEFT);
                $received=$status==='Paid' ? $w->price : $deposit;
                $id=DB::table('orders')->insertGetId([
                    'watch_id'=>$w->id,'code'=>$code,'customer'=>'Demo Customer '.str_pad($serial,2,'0',STR_PAD_LEFT),
                    'contact'=>'demo'.$serial.'@example.invalid','item'=>$w->brand.' '.$w->model,
                    'status'=>$status,'price'=>$w->price,'cost'=>$w->cost,'ordered'=>$ordered,
                    'sold'=>$sold,'expires'=>$sold?\Illuminate\Support\Carbon::parse($sold)->addYearNoOverflow()->toDateString():null,
                    'deposit'=>$deposit,'deposit_date'=>$deposit?$ordered:null,
                    'direct_sale'=>$direct,'watch_photo'=>$w->photo,'eta'=>$eta,
                    'terms_accepted_at'=>now(),'fulfillment_status'=>$fulfillment,
                    'dp_percent'=>20,'dp_required'=>(int)ceil($w->price*.2),
                ]);
                if ($deposit) DB::table('order_payments')->insert(['order_id'=>$id,'kind'=>'Downpayment','amount'=>$deposit,'paid_on'=>$ordered]);
                if ($status==='Paid' && $received>$deposit) DB::table('order_payments')->insert(['order_id'=>$id,'kind'=>$deposit?'Final payment':'Full payment','amount'=>$received-$deposit,'paid_on'=>$sold]);
                if ($status==='Paid' || in_array($status,['Processing','Ready'],true)) Inventory::change($w->id,-1,$status==='Paid'?'Presentation sale':'Presentation reservation',$id);
                return $id;
            };
            for ($i=0;$i<8;$i++) {
                $day = today()->subMonthsNoOverflow(5-min(5,$i))->subDays($i%3+1)->toDateString();
                $createOrder($i,'Paid',$day,$day,0,null,$i%2===0,'Handed over');
            }
            $createOrder(8,'Pending',today()->subDays(3)->toDateString(),null,0,today()->addDays(10)->toDateString());
            $createOrder(9,'Processing',today()->subDays(6)->toDateString(),null,(int)ceil($models[9][6]*.2),today()->addDays(3)->toDateString());
            $createOrder(10,'Ready',today()->subDays(12)->toDateString(),null,(int)ceil($models[10][6]*.2),today()->toDateString(),false,'Ready');
            $createOrder(11,'Paid',today()->subDays(5)->toDateString(),today()->subDays(2)->toDateString(),0,today()->addDays(6)->toDateString(),false,'Awaiting arrival');
            for ($i=0;$i<6;$i++) DB::table('expenses')->insert([
                'description'=>['Sample packaging','Sample local delivery','Sample advertising','Sample shipping','Sample service supplies','Sample promotion'][$i],
                'date'=>today()->subMonthsNoOverflow(5-$i)->subDays(1)->toDateString(),'amount'=>1500+$i*800,
            ]);
            foreach ([['Sample GMT collection','Illustrative pre-order handover story.','sequence/001.jpg',1],['Sample watch feature','Illustrative sold-gallery post.','hero.png',1],['Sample watch detail','Draft example for gallery management.','sequence/096.jpg',0]] as $i=>[$title,$caption,$photo,$published]) {
                DB::table('transaction_posts')->insert(['title'=>$title,'caption'=>$caption,'date'=>today()->subDays($i+1)->toDateString(),'photo'=>$photo,'gallery'=>'[]','published'=>$published]);
            }
        });
        $this->command?->info('Presentation database seeded with 30 watch models, sample orders, payments, expenses and gallery posts.');
    }
}
