// The Twig back-office ships Bootstrap 5 without jQuery: the delete button opens the confirmation
// modal through data-bs-toggle/data-bs-target, and the modal receives the slide id from the button
// that opened it (event.relatedTarget) before its form submits.
document.addEventListener('DOMContentLoaded', function () {
    var dialog = document.getElementById('delete-carousel-dialog');
    var imageIdField = document.getElementById('carousel-image-delete-id');

    if (!dialog || !imageIdField) {
        return;
    }

    dialog.addEventListener('show.bs.modal', function (event) {
        var trigger = event.relatedTarget;
        imageIdField.value = trigger ? trigger.getAttribute('data-id') : '';
    });
});
