const previousPage = document.getElementById('previous-page');

if (previousPage && history.length > 1 && document.referrer) {
    const referrer = new URL(document.referrer);

    if (referrer.origin === location.origin && referrer.href !== location.href) {
        previousPage.hidden = false;
        previousPage.addEventListener('click', () => history.back());
    }
}
