(function () {
  if (window.top !== window.self) return;

  var script = document.currentScript || document.getElementById('root-url-shell');
  if (!script) return;

  var appBase = new URL('../', script.src);
  if (
    window.location.origin !== appBase.origin ||
    window.location.pathname === appBase.pathname ||
    window.location.pathname.indexOf(appBase.pathname) !== 0
  ) {
    return;
  }

  var requestedUrl = window.location.href;
  window.history.replaceState(window.history.state, document.title, appBase.pathname);

  var frame = document.createElement('iframe');
  frame.title = 'A.N.I.H.A.N. portal';
  frame.setAttribute('style', 'display:block;width:100%;height:100%;border:0');
  frame.addEventListener('load', function () {
    if (frame.contentDocument) {
      document.title = frame.contentDocument.title;
    }
  });

  document.documentElement.style.height = '100%';
  document.body.style.height = '100%';
  document.body.style.margin = '0';
  document.body.style.overflow = 'hidden';
  while (document.body.firstChild) {
    document.body.removeChild(document.body.firstChild);
  }
  document.body.appendChild(frame);
  frame.src = requestedUrl;
})();
