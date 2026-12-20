export function statusTone(status) {
    switch (status) {
        case 'draft':
            return 'slate';
        case 'sent':
            return 'sky';
        case 'partially_received':
            return 'amber';
        case 'received':
            return 'blue';
        case 'closed':
            return 'emerald';
        case 'cancelled':
            return 'red';
        default:
            return 'slate';
    }
}
