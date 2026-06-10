async function sha512Hex(message) {
    const enc  = new TextEncoder();
    const buf  = await crypto.subtle.digest('SHA-512', enc.encode(message));
    const hex  = Array.from(new Uint8Array(buf))
        .map(b => b.toString(16).padStart(2, '0'))
        .join('');
    return hex;
}

function passwordIsStrong(pw) {
    if (typeof pw !== 'string' || pw.length < 9)  return false;
    if (!/[A-Z]/.test(pw)) return false;
    if (!/[a-z]/.test(pw)) return false;
    if (!/\d/.test(pw))    return false;
    return true;
}

function emailLooksValid(email) {
    return typeof email === 'string'
        && email.length >= 5
        && email.indexOf('@') > 0;
}

function detectOS() {
    const ua = navigator.userAgent;
    if (/Windows/i.test(ua))  return 'Windows';
    if (/Android/i.test(ua))  return 'Android';
    if (/iPhone|iPad|iPod/i.test(ua)) return 'iOS';
    if (/Mac OS/i.test(ua))   return 'macOS';
    if (/Linux/i.test(ua))    return 'Linux';
    return 'Unknown';
}

function showError(message) {
    Swal.fire({ icon: 'error', title: 'Error', text: message });
}
function showInfo(title, html) {
    Swal.fire({ icon: 'info', title: title, html: html });
}
function showSuccess(message) {
    Swal.fire({ icon: 'success', title: 'OK', text: message,
                timer: 1500, showConfirmButton: false });
}

function refreshCartBadge() {
    if (!window.SHOP || !SHOP.loggedIn) return;
    $.getJSON(SHOP.base + '/ajax/cart_count.php', function(r) {
        if (r && typeof r.count !== 'undefined') {
            $('#cart-badge').text(r.count);
        }
    });
}

function refreshOnlineUsers() {
    if (!window.SHOP || !SHOP.loggedIn) return;
    $.getJSON(SHOP.base + '/ajax/online_users.php', function(r) {
        if (r && typeof r.online !== 'undefined') {
            $('#online-users-count').text(r.online);
        }
    });
}

function pingActivity() {
    if (!window.SHOP || !SHOP.loggedIn) return;
    $.post(SHOP.base + '/ajax/update_activity.php');
}

$(function () {
    if (window.SHOP && SHOP.loggedIn) {
        pingActivity();
        refreshCartBadge();
        refreshOnlineUsers();

        setInterval(function () {
            pingActivity();
            refreshOnlineUsers();
            refreshCartBadge();
        }, 15000);
    }
});
