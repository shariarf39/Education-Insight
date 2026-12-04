import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';
import typography from '@tailwindcss/typography';

const v = (name) => `rgb(var(--c-${name}) / <alpha-value>)`;

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
        './app/**/*.php',
    ],

    theme: {
        screens: {
            xs: '360px',
            sm: '640px',
            md: '768px',
            lg: '1024px',
            xl: '1280px',
        },
        container: {
            center: true,
            padding: { DEFAULT: '1rem', lg: '1.5rem' },
            screens: { xl: '1280px' },
        },
        extend: {
            colors: {
                brand: { DEFAULT: v('primary'), 50: '#EEF2F9', 100: '#D5DEEE', 600: v('primary'), 700: '#0A1F45', 900: '#06142E' },
                accent: { DEFAULT: v('accent') },
                teal: { DEFAULT: v('secondary') },
                gold: { DEFAULT: v('gold'), light: '#E3C77A' },
                ink: { DEFAULT: '#0F172A', 700: '#334155', 500: '#64748B', 200: '#E2E8F0', 50: '#F8FAFC' },
            },
            fontFamily: {
                sans: ['"Hind Siliguri"', 'Inter', ...defaultTheme.fontFamily.sans],
                en: ['Inter', '"Hind Siliguri"', ...defaultTheme.fontFamily.sans],
                serif: ['"Noto Serif Bengali"', 'Merriweather', ...defaultTheme.fontFamily.serif],
                'serif-en': ['Merriweather', '"Noto Serif Bengali"', ...defaultTheme.fontFamily.serif],
            },
            maxWidth: { site: '1280px' },
            keyframes: {
                ticker: { '0%': { transform: 'translateX(0)' }, '100%': { transform: 'translateX(-50%)' } },
                shimmer: { '100%': { transform: 'translateX(100%)' } },
            },
            animation: {
                ticker: 'ticker var(--ticker-duration, 60s) linear infinite',
            },
        },
    },

    plugins: [forms, typography],
};
