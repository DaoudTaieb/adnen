<template>
    <router-view />
</template>

<script>
export default {
    name: 'App'
}
</script>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
    -webkit-font-smoothing: antialiased;
    -moz-osx-font-smoothing: grayscale;
}

#app {
    min-height: 100vh;
}

/* Responsive Global Styles */
@media (max-width: 768px) {
    body {
        font-size: 14px;
    }

    h1 {
        font-size: 1.75rem;
    }

    h2 {
        font-size: 1.5rem;
    }

    h3 {
        font-size: 1.25rem;
    }
}

@media (max-width: 480px) {
    body {
        font-size: 13px;
    }

    h1 {
        font-size: 1.5rem;
    }

    h2 {
        font-size: 1.25rem;
    }

    h3 {
        font-size: 1.1rem;
    }
}

/* Touch-friendly buttons on mobile */
@media (max-width: 768px) {
    button,
    .btn,
    a.btn {
        min-height: 44px;
        min-width: 44px;
        padding: 0.75rem 1rem;
    }
}

/* Prevent text selection on mobile for better UX */
@media (max-width: 768px) {
    button,
    .btn {
        -webkit-tap-highlight-color: transparent;
        user-select: none;
    }
}
</style>

