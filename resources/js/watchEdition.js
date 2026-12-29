export const editionLabels = {
    standard: "Standard edition",
    limited: "Limited Edition",
    discontinued: "Discontinued Model",
};

export function watchEdition(watch) {
    return Number(watch.discontinued_model) ? "discontinued" : Number(watch.limited_edition) ? "limited" : "standard";
}
