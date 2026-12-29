export const isConsigned = watch => Number(watch.consigned) === 1;
export const ownedStockCost = watch => isConsigned(watch) || watch.listing_type === 'preorder'
    ? 0
    : (Number(watch.stock) || 0) * (Number(watch.cost) || 0);
