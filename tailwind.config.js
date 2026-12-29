import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

export default {
    // The interface is light only. "class" stops the operating system's dark mode
    // from half-applying through vendor views such as the paginator.
    darkMode: 'class',

    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './app/View/Components/**/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            colors: {
                ink: { DEFAULT: '#12203a', soft: '#1d2f50', line: '#2b3f63' },
                brand: {
                    50: '#eef5fd',
                    100: '#d9e8fa',
                    200: '#b4d0f4',
                    300: '#84b2ec',
                    400: '#5093e1',
                    500: '#2a78d6',
                    600: '#1f62b5',
                    700: '#1a4f92',
                    800: '#184275',
                    900: '#173760',
                },
                // Chart series, checked for colour-blind separation and contrast.
                series: { in: '#2a78d6', out: '#d9772b' },
            },
            fontFamily: {
                sans: ['"Figtree Variable"', ...defaultTheme.fontFamily.sans],
            },
        },
    },

    plugins: [forms],
};
