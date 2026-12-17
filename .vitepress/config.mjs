// The documentation site: VitePress with the repository as its source. site/index.md is the home
// page, the README is the introduction and the guides of docs/ are the other pages, so the same
// Markdown works on GitHub and on the site. Links between pages are written as relative paths
// of the source files (as GitHub needs them) and rewritten here to the routes of the site; links
// to anything that is not a page (sources, tests, LICENSE) go to GitHub. Every other dead link
// fails the build.
import { globSync } from 'node:fs'
import { posix, relative } from 'node:path'
import { fileURLToPath } from 'node:url'
import { defineConfig } from 'vitepress'

const REPOSITORY = 'https://github.com/shellrent/eppresso'
const SITE = 'https://eppresso.shellrent.dev'
const root = fileURLToPath(new URL('../', import.meta.url))

// The source files published as pages, with their path on the site.
const ROUTES = {
  'site/index.md': 'index.md',
  'README.md': 'introduction.md',
  'docs/README.md': 'docs/index.md',
  'docs/01-getting-started.md': 'docs/getting-started.md',
  'docs/02-domain-commands.md': 'docs/domain-commands.md',
  'docs/03-contact-commands.md': 'docs/contact-commands.md',
  'docs/04-host-commands.md': 'docs/host-commands.md',
  'docs/05-session-and-poll.md': 'docs/session-and-poll.md',
  'docs/06-registro-it.md': 'docs/registro-it.md',
  'docs/07-eurid-eu.md': 'docs/eurid.md',
  'docs/08-error-handling.md': 'docs/error-handling.md',
  'docs/09-it-com.md': 'docs/it-com.md',
  'docs/10-generic-gtld.md': 'docs/generic-gtld.md',
  'docs/architecture/0001-transport-and-session.md': 'docs/architecture/0001-transport-and-session.md',
  'CHANGELOG.md': 'changelog.md',
  'CONTRIBUTING.md': 'contributing.md',
  'SECURITY.md': 'security.md'
}
const SKIPPED = new Set(['node_modules', 'vendor', '.cache', '.git', 'build', '.vitepress'])
// Every other Markdown file of the repository (AGENTS.md, fixture notes…).
const EXCLUDED = globSync('**/*.md', { cwd: root, exclude: path => SKIPPED.has(posix.basename(String(path.name ?? path))) })
  .map(path => path.split('\\').join('/'))
  .filter(path => !(path in ROUTES))

/** The route of a page: its path on the site without the .md extension. */
const route = page => '/' + ROUTES[page].replace(/(^|\/)index\.md$/, '$1').replace(/\.md$/, '')

/** The GitHub address of a path of the repository: a folder (ending with /) or a file. */
const onGitHub = path => `${REPOSITORY}/${path.endsWith('/') ? 'tree' : 'blob'}/main/${path}`

/** A relative link of a source file: the route of the page it points to, else GitHub. */
export const rewriteLink = (href, source) => {
  if (!href || /^([a-z][\w+.-]*:|#|\/)/i.test(href)) return href
  const [path, hash = ''] = href.split('#')
  const target = posix.normalize(posix.join(posix.dirname(source), path))
  const anchor = hash ? `#${hash}` : ''
  return target in ROUTES ? route(target) + anchor : onGitHub(target) + anchor
}

/** The anchors of the headings as GitHub makes them, so that the same links work on both. */
const slugify = text => text.trim().toLowerCase()
  .replace(/[^\p{L}\p{N}\s_-]/gu, '')
  .replace(/\s/g, '-')

const replaceHrefs = (html, source) =>
  html.replace(/href="([^"]+)"/g, (_, href) => `href="${rewriteLink(href, source)}"`)

const linksOfTheSite = md => {
  md.core.ruler.push('eppresso-links', state => {
    // Titles are parsed without a file: they have no links to rewrite.
    if (!state.env.path) return
    const source = relative(root, state.env.path).split('\\').join('/')
    for (const block of state.tokens) {
      if (block.type === 'html_block') {
        // The logo is the heading of the README on GitHub and Packagist; on the site the page has
        // a title of its own, since the navigation bar already shows the logo.
        block.content = block.content.includes('class="readme-logo"')
          ? '<h1 id="introduction" tabindex="-1">Introduction</h1>\n'
          : replaceHrefs(block.content, source)
      }
      for (const token of block.children ?? []) {
        if (token.type === 'link_open') token.attrSet('href', rewriteLink(token.attrGet('href'), source))
        if (token.type === 'html_inline') token.content = replaceHrefs(token.content, source)
      }
    }
  })
}

const guide = [
  { text: 'Introduction', link: '/introduction' },
  { text: 'Getting started', link: '/docs/getting-started' },
  { text: 'Domain commands', link: '/docs/domain-commands' },
  { text: 'Contact commands', link: '/docs/contact-commands' },
  { text: 'Host commands', link: '/docs/host-commands' },
  { text: 'Session and poll', link: '/docs/session-and-poll' },
  { text: 'Error handling', link: '/docs/error-handling' }
]
const registries = [
  { text: 'Registro.it (.it, edu.it)', link: '/docs/registro-it' },
  { text: 'EURid (.eu)', link: '/docs/eurid' },
  { text: '.it.com', link: '/docs/it-com' },
  { text: 'Generic gTLD / ICANN', link: '/docs/generic-gtld' }
]
const project = [
  { text: 'Changelog', link: '/changelog' },
  { text: 'Contributing', link: '/contributing' },
  { text: 'Security', link: '/security' },
  { text: 'ADR 0001: transport and session', link: '/docs/architecture/0001-transport-and-session' }
]

export default defineConfig({
  title: 'eppresso',
  description: 'A PHP 8.3+ EPP client for domain registries: RFC EPP over HTTPS and TCP/TLS, Registro.it, EURid, .it.com and ICANN gTLDs.',
  lang: 'en-US',
  srcDir: '.',
  srcExclude: [...[...SKIPPED].map(dir => `**/${dir}/**`), ...EXCLUDED],
  rewrites: ROUTES,
  cleanUrls: true,
  lastUpdated: true,
  outDir: '.vitepress/dist',
  cacheDir: '.cache/vitepress',
  sitemap: { hostname: SITE },
  head: [
    ['link', { rel: 'icon', type: 'image/svg+xml', href: '/eppresso-brandmark.svg' }],
    ['meta', { name: 'theme-color', content: '#a35d23' }],
    ['meta', { property: 'og:type', content: 'website' }],
    ['meta', { property: 'og:site_name', content: 'eppresso' }],
    ['meta', { property: 'og:image', content: `${SITE}/eppresso-social.png` }],
    ['meta', { name: 'twitter:card', content: 'summary_large_image' }]
  ],
  transformPageData(page) {
    if (page.filePath === 'README.md') page.title = 'Introduction'
  },
  // NEON (the format of the PHPStan configuration) is close enough to YAML for highlighting.
  markdown: { config: linksOfTheSite, anchor: { slugify }, languageAlias: { neon: 'yaml' } },
  vite: {
    // The logos, the favicon and the social card are served from docs/assets.
    publicDir: fileURLToPath(new URL('../docs/assets/', import.meta.url)),
    server: { fs: { allow: [root] } }
  },
  themeConfig: {
    logo: { light: '/eppresso-brandmark.svg', dark: '/eppresso-brandmark.svg', alt: '' },
    nav: [
      { text: 'Guide', link: '/introduction', activeMatch: '^/(introduction|docs/(getting-started|domain|contact|host|session|error))' },
      { text: 'Registries', items: registries },
      { text: 'Changelog', link: '/changelog' },
      { text: 'Packagist', link: 'https://packagist.org/packages/shellrent/eppresso' }
    ],
    sidebar: [
      { text: 'Guide', items: guide },
      { text: 'Registries', items: registries },
      { text: 'Project', items: project }
    ],
    outline: { level: [2, 3] },
    search: { provider: 'local' },
    socialLinks: [{ icon: 'github', link: REPOSITORY }],
    // The pattern is serialized for the browser: it cannot use the constants of this file.
    editLink: { pattern: ({ filePath }) => `https://github.com/shellrent/eppresso/edit/main/${filePath}`, text: 'Edit this page on GitHub' },
    footer: {
      message: 'Released under the MIT License. A <a href="https://www.shellrent.com">Shellrent</a> open source project.',
      copyright: 'Copyright © 2026 Tobia Zanarella'
    }
  }
})
