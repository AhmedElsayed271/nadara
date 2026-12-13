/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './resources/views/**/*.blade.php',
        './resources/js/**/*.{vue,js}',
    ],
    theme: {
        extend: {
            colors: {
                primary: {
                    50: '#EEF2FF',
                    100: '#E0E7FF',
                    200: '#C7D2FE',
                    300: '#A5B4FC',
                    400: '#818CF8',
                    500: '#6366F1',
                    600: '#4F46E5',
                    700: '#4338CA',
                    800: '#3730A3',
                    900: '#312E81',
                },
                ink: '#111827',
                muted: '#6B7280',
                surface: '#FFFFFF',
                canvas: '#F7F8FC',
                line: '#E6E9F0',
                accent: '#F59E0B',
                success: '#10B981',
                danger: '#EF4444',
            },
            fontFamily: {
                sans: ['Cairo', 'Inter', 'Segoe UI', 'Tahoma', 'Arial', 'sans-serif'],
                latin: ['Inter', 'Segoe UI', 'sans-serif'],
            },
            boxShadow: {
                card: '0 1px 2px rgba(16, 24, 40, 0.04), 0 8px 24px rgba(16, 24, 40, 0.06)',
                float: '0 18px 40px rgba(49, 46, 129, 0.18)',
            },
            borderRadius: {
                xl2: '1.125rem',
            },
        },
    },
    plugins: [],
};
