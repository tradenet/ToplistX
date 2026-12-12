// Sends the control panel's CSRF token with every request back to the control panel:
// in an X-CSRF-Token header for AJAX, and in a hidden csrf_token field for posted forms.
(function($) {
    var meta = document.getElementsByTagName('meta'), token = '';
    for( var i = 0; i < meta.length; i++ )
        if( meta[i].getAttribute('name') == 'csrf-token' ) token = meta[i].getAttribute('content');

    if( !token )
        return;

    // Relative URLs, and absolute ones with this page's protocol and host
    function sameOrigin(url) {
        if( !url || !/^[a-z][a-z0-9+.-]*:|^\/\//i.test(url) ) return true;
        var a = document.createElement('a');
        a.href = url;
        return a.protocol == location.protocol && a.host == location.host;
    }

    var ajax = $.ajax;
    $.ajax = function(s) {
        if( s && typeof s == 'object' && sameOrigin(s.url) ) {
            var before = s.beforeSend;
            s.beforeSend = function(xhr) {
                xhr.setRequestHeader('X-CSRF-Token', token);
                if( before ) return before.apply(this, arguments);
            };
        }
        return ajax.apply(this, arguments);
    };

    function addField(form) {
        if( (form.getAttribute('method') || '').toLowerCase() != 'post' || form.elements['csrf_token'] ) return;
        if( !sameOrigin(form.getAttribute('action')) ) return;
        var input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'csrf_token';
        input.value = token;
        form.appendChild(input);
    }

    $(function() {
        var forms = document.getElementsByTagName('form');
        for( var i = 0; i < forms.length; i++ ) addField(forms[i]);
    });
})(jQuery);
