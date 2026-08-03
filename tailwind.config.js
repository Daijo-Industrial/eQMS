import defaultTheme from 'tailwindcss/defaultTheme';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                slate: {
                    850: '#151e2e',
                    900: '#0f172a',
                },
                primary: {
                    500: '#3b82f6',
                    600: '#2563eb',
                }
            }
        },
    },

    plugins: [require('@tailwindcss/forms')],
};
