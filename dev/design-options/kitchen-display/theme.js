/* Runs before first paint so light mode never flashes dark. */
try { document.documentElement.dataset.theme = localStorage.getItem('kd-theme') || 'dark'; } catch (e) { document.documentElement.dataset.theme = 'dark'; }
