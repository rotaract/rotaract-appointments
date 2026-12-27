import js from '@eslint/js';
import globals from 'globals';

export default [
	{ ignores: [ '**/vendor/**' ] },
	js.configs.recommended,
	{
		files: [ 'public/js/*.js', 'admin/js/*.js' ],
		languageOptions: {
			ecmaVersion: 2020,
			sourceType: 'script',
			globals: {
				...globals.browser,
				FullCalendar: 'readonly',
			},
		},
		rules: {
			curly: 'error',
			eqeqeq: [ 'error', 'always', { null: 'ignore' } ],
			'no-bitwise': 'error',
			'no-caller': 'error',
			'no-extend-native': 'error',
			'no-new': 'error',
			'no-sequences': 'error',
			'no-use-before-define': [ 'error', { functions: false } ],
			'no-var': 'error',
		},
	},
];
