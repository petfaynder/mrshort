import './bootstrap';
// flag-icons CSS already imported in app.css - removed duplicate

// Lazy-load tutorial only when needed on main dashboard (saves ~45 KiB initial bundle)
function maybeLoadTutorial() {
    if (window.showTutorial && !window.__tutorialLoaded) {
        window.__tutorialLoaded = true;
        import('./tutorial').catch(err => console.error('Tutorial load failed:', err));
    }
}

if (document.readyState !== 'loading') {
    maybeLoadTutorial();
} else {
    document.addEventListener('DOMContentLoaded', maybeLoadTutorial, { once: true });
}

// AdBlock detector - only load on pages that need it
if (window.enableAdblockDetection) {
    import('./adblock-detector');
}
