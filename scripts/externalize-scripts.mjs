// Moves inline <script> blocks of a built HTML file into hashed files in its
// assets directory, so that it runs under a CSP of script-src 'self'.
//
// Usage: externalize-scripts.mjs <html file> <URL prefix of its directory>
import { createHash } from 'node:crypto'
import { readFileSync, writeFileSync } from 'node:fs'
import { dirname, join } from 'node:path'

const [file, prefix] = process.argv.slice(2)

const html = readFileSync(file, 'utf8')
	.replace(/<script>([\s\S]*?)<\/script>/g, (_, code) => {
		const hash = createHash('sha256').update(code).digest('hex').slice(0, 8)
		const name = `assets/inline-${hash}.js`
		writeFileSync(join(dirname(file), name), code)
		return `<script src="${prefix}${name}"></script>`
	})
	// Would offer to install Cinny outside of Nextcloud
	.replace(/\s*<link rel="manifest"[^>]*>/, '')

if (/<script(?![^>]*\ssrc=)/.test(html)) {
	throw new Error(`${file} still contains inline scripts`)
}
writeFileSync(file, html)
