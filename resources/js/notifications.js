import Swal from "sweetalert2";

const base = Swal.mixin({
    heightAuto: false,
    buttonsStyling: false,
    reverseButtons: true,
    customClass: {
        popup: "bdPopup",
        confirmButton: "bdConfirm",
        cancelButton: "bdCancel",
    },
});
export async function confirmOrder(order, action, amount) {
    const config = {
        Paid: [
            "Confirm full payment?",
            "Confirm payment",
            "Record " +
                amount +
                " as received for " +
                order.item +
                ". This completes the sale and issues the invoice.",
        ],
        Ready: [
            "Ready for handover?",
            "Mark ready",
            order.item +
                " will appear as ready on the customer’s tracking page.",
        ],
        HandedOver: [
            "Confirm handover?",
            "Mark handed over",
            order.item + " will be marked as handed over to the customer.",
        ],
        Cancelled: [
            "Cancel this order?",
            "Cancel order",
            order.item +
                " · " +
                order.code +
                ". " +
                (order.deposit
                    ? "The reserved watch will return to stock. Recorded payments stay in the history."
                    : "This will close the pre-order."),
        ],
    }[action];
    const answer = await base.fire({
        titleText: config[0],
        text: config[2],
        confirmButtonText: config[1],
        cancelButtonText: action === "Cancelled" ? "Keep order" : "Go back",
        icon: action === "Cancelled" ? "warning" : "question",
        iconColor: action === "Cancelled" ? "#ac302b" : "#242424",
        showCancelButton: true,
        focusCancel: true,
        customClass: {
            popup: "bdPopup",
            confirmButton:
                action === "Cancelled" ? "bdConfirm danger" : "bdConfirm",
            cancelButton: "bdCancel",
        },
    });
    return answer.isConfirmed;
}
export function notifySaved(message) {
    return base.fire({
        toast: true,
        position: "top-end",
        icon: "success",
        titleText: message,
        showConfirmButton: false,
        timer: 2400,
        timerProgressBar: true,
        customClass: { popup: "bdToast" },
        didOpen: (toast) => {
            toast.onmouseenter = Swal.stopTimer;
            toast.onmouseleave = Swal.resumeTimer;
        },
    });
}
export function showError(message) {
    return base.fire({
        titleText: "Something went wrong",
        text: message,
        icon: "error",
        confirmButtonText: "Close",
    });
}
