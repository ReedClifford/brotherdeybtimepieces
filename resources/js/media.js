export function mediaUrl(path) {
    return /^(photos|highlights)\//.test(path) ? '/media?path='+encodeURIComponent(path) : '/'+path
}
