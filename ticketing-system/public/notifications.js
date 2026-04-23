// Simple polling-based notifications UI
document.addEventListener('DOMContentLoaded', function(){
    const icon = document.getElementById('header-notif-btn');
    const badge = document.getElementById('header-notif-count');
    const panel = document.getElementById('header-notif-menu');
    let lastSeen = 0;

    function fetchNotifs(){
        fetch('../public/get_notifications.php')
            .then(r => r.json())
            .then(data => {
                if (!data) return;
                const count = data.count || 0;
                if (badge) badge.textContent = count > 0 ? count : '';

                if (data.items && data.items.length){
                    // show latest as toast if new
                    const latest = data.items[0];
                    const created = new Date(latest.created_at).getTime();
                    if (created > lastSeen){
                        showToast(latest.message || 'New notification', latest.url);
                        lastSeen = created;
                    }
                    renderPanel(data.items);
                }
            }).catch(e => console.error(e));
    }

    function renderPanel(items){
        const list = document.getElementById('header-notif-list');
        if (!list) return;
        list.innerHTML = '';
        items.forEach(n => {
            const el = document.createElement('div');
            el.className = 'notif-item' + (n.is_read == 0 ? ' unread' : '');
            el.innerHTML = `<div class="notif-msg">${escapeHtml(n.message || '')}</div><div class="notif-meta">${n.actor_name||'System'} • ${n.created_at}</div>`;
            el.addEventListener('click', function(){
                // mark read then navigate
                fetch('../public/mark_notification_read.php', {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:'id='+encodeURIComponent(n.id)});
                window.location.href = n.url || ('user_ticket_detail.php?id=' + (n.ticket_id || ''));
            });
            list.appendChild(el);
        });
    }

    function showToast(message, url){
        const toast = document.createElement('div');
        toast.className = 'notif-toast';
        toast.innerHTML = `<div>${escapeHtml(message)}</div>`;
        toast.addEventListener('click', ()=>{ if (url) window.location.href = url; });
        document.body.appendChild(toast);
        setTimeout(()=>{ toast.classList.add('visible'); }, 50);
        setTimeout(()=>{ toast.classList.remove('visible'); setTimeout(()=>toast.remove(),300); }, 7000);
    }

    function escapeHtml(s){ return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }

    // View all notifications function
    window.viewAllNotifications = function(event) {
        event.preventDefault();
        // For now, redirect to a notifications page, but since it doesn't exist, maybe just close the menu
        panel.classList.remove('open');
        // TODO: implement a full notifications page
    };

    if (icon){
        icon.addEventListener('click', function(e){
            e.preventDefault();
            if (panel) panel.classList.toggle('open');
        });
    }

    // initial fetch and polling
    fetchNotifs();
    setInterval(fetchNotifs, 10000);
});
