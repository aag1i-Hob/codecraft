import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';
import typography from '@tailwindcss/typography';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],
    safelist: [
        { pattern: /bg-(indigo|purple|blue|emerald|amber|red|orange|violet|cyan|green|yellow|slate)-(50|100|200|300|400|500|600|700|800|900)/ },
        { pattern: /border-(indigo|purple|blue|emerald|amber|red|orange|violet|cyan|green|yellow|slate)-(50|100|200|300|400|500|600|700|800|900)/ },
        { pattern: /text-(indigo|purple|blue|emerald|amber|red|orange|violet|cyan|green|yellow|slate)-(50|100|200|300|400|500|600|700|800|900)/ },
        'badge-easy', 'badge-medium', 'badge-hard',
    ],
    theme: {
        extend: {
            fontFamily: {
                sans: ['Nunito', ...defaultTheme.fontFamily.sans],
                mono: ['JetBrains Mono', ...defaultTheme.fontFamily.mono],
            },
            colors: {
                eyesh: {
                    primary: '#4f46e5',
                    accent:  '#f59e0b',
                },
            },
        },
    },
    plugins: [forms, typography],
};
