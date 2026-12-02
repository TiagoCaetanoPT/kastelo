import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['"Plus Jakarta Sans"', ...defaultTheme.fontFamily.sans],
                display: ['"Space Grotesk"', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                obsidian: '#0F1115',
                slateDark: '#171A21',
                slateCard: '#1E2229',
                offwhite: '#F8F9FA',
                crimson: {
                    DEFAULT: '#C81E1E',
                    hover: '#A81818',
                    light: '#FEF2F2',
                },
                stoneGold: '#B89F72',
            },
        },
    },

    plugins: [forms],
};