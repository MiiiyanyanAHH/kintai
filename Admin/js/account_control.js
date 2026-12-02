const disableBtn = document.getElementById('disable_modalbtn');
const disableModal = document.getElementById('disable_modal');
const disableNO = document.getElementById('cancel_disable');
const toast = document.getElementById('toast');

disableBtn.addEventListener('click', () => {
    disableModal.hidden = false;
});


disableNO.addEventListener('click', () => {
    disableModal.hidden = true;
});

if (toast) {
    setTimeout(() => {
        toast.remove();
    }, 3000);
}
