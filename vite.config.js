import { createAppConfig } from '@nextcloud/vite-config'
import { readFileSync } from 'node:fs'

const { version } = JSON.parse(readFileSync(new URL('./cinny.json', import.meta.url), 'utf8'))

export default createAppConfig({
	main: 'src/main.js',
	logout: 'src/logout.js',
	settings: 'src/settings.js',
}, {
	appName: 'cinny',
	replace: { CINNY_VERSION: JSON.stringify(version) },
})
