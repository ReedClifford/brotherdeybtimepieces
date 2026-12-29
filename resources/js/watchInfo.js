export function watchSpecs(watch) {
    return (watch.specifications || '').split('\n').filter(line => line.trim()).map(line => {
        const colon = line.indexOf(':');
        return colon > 0 ? [line.slice(0, colon).trim(), line.slice(colon + 1).trim()] : ['Details', line.trim()];
    }).filter(([, value]) => value);
}

export function watchMovement(watch) {
    const movement = watchSpecs(watch).find(([label]) => /^movement$/i.test(label))?.[1];
    if (movement) return movement;
    const match = (watch.details || '').match(/\b(automatic|quartz|solar|spring drive|manual winding|hand-wound|mechanical)\b/i);
    return match ? match[0].replace(/^./, c => c.toUpperCase()) : '';
}

export function caseSize(watch) {
    const explicit = watchSpecs(watch).find(([label]) => /^(case (size|diameter)|diameter)$/i.test(label))?.[1];
    const match = (explicit || watch.details || '').match(/(\d+(?:\.\d+)?)\s*mm\b/i);
    return match ? Number(match[1]) : 0;
}

export function watchAvailability(watch) {
    return watch.stock != null && Number(watch.stock) <= 0 ? 'Sold out' : watch.listing_type === 'preorder' ? 'Pre-order' : 'In stock';
}
