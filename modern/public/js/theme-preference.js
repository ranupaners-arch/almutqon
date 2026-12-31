try {
    if (document.documentElement.getAttribute('data-theme') === 'system') {
        document.documentElement.setAttribute(
            'data-theme',
            matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'
        );
    }
} catch (error) {}
