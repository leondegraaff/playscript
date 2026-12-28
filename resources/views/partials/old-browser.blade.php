{{--
    The browser inside a television is often years old. The limits are those of
    Tailwind: Chrome 111, Safari 16.4 and Firefox 128. Such a browser may not
    know our stylesheet or the syntax of our scripts, so this stands on its own
    and takes away what the app would start in.
--}}
<div id="old-browser" role="alert" hidden style="font: 600 5vw/1.3 sans-serif; text-align: center; padding: 20vh 8vw">
    {{ __('messages.browser_too_old') }}
</div>
<script>
    (function () {
        var css = window.CSS;

        if (css && css.registerProperty && css.supports && css.supports('color', 'color-mix(in oklab, red, blue)')) {
            return;
        }

        var app = document.getElementById('app');

        if (app) {
            app.parentNode.removeChild(app);
        }

        document.getElementById('old-browser').removeAttribute('hidden');
    })();
</script>
