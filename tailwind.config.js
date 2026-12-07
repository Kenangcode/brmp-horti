import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            colors: {
                brandBg: '#F8FAFC',
                brandCard: '#FFFFFF',
                brandGreen: '#2E6C31',
                brandBlue: '#153987',
                brandYellow: '#EBC815',
                brandText: '#1F2937',
                brandMuted: '#6B7280',
                brandBorder: '#E5E7EB',
                brandAlert: '#DC2626',
            },
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
            },
        },
    },

    plugins: [forms],
};
