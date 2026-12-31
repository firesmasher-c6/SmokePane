// Added as a <link> so the fonts never hold up the panel's own styles.
const link = document.createElement('link');
link.rel = 'stylesheet';
link.referrerPolicy = 'no-referrer';
link.href =
    'https://fonts.googleapis.com/css2?family=Geist+Mono:wght@400;500;600&family=Instrument+Serif&family=Instrument+Sans:wght@400;500;600;700&family=Syne:wght@600;700;800&display=swap';
document.head.appendChild(link);

export {};
