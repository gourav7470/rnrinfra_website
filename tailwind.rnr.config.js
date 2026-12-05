/** @type {import('tailwindcss').Config} */
module.exports = {
    content: [
        './resources/views/**/*.blade.php',
        './resources/css/cms-safelist.txt',
        './app/**/*.php',
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
    ],
    theme: {
        extend: {
            fontFamily: {
                sans: ['Poppins', 'system-ui', 'sans-serif'],
            },
            colors: {
                rnr: {
                    navy: '#09121d',
                    dark: '#0d1b2a',
                    slate: '#162a45',
                    cyan: '#00bcd4',
                    teal: '#00838f',
                    gold: '#d4af37',
                },
            },
        },
    },
    plugins: [],
};
