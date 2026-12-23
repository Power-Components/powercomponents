import { defineConfig } from 'vitepress'
import llmstxt from 'vitepress-plugin-llms'

const navPackage = (icon: string, name: string, hint: string) =>
  `<span class="pc-nav-pkg">${icon}<span><strong>${name}</strong><small>${hint}</small></span></span>`

export default defineConfig({
  vite: {
    plugins: [
      llmstxt({
        domain: 'https://powercomponents.dev',
        description:
          'Power Components ecosystem for Laravel: Turbine (headless data engine), PowerGrid (Livewire data tables), and Partials (surgical Livewire 4 DOM updates).',
      }),
    ],
  },
  title: 'Power Components',
  description: 'Power your Laravel data UIs: one engine, any frontend.',
  head: [
    [
      'script',
      {},
      "try{if(localStorage.getItem('pc-banner-dismissed')==='1')document.documentElement.classList.add('pc-no-banner')}catch(e){}",
    ],
    ['link', { rel: 'preconnect', href: 'https://fonts.googleapis.com' }],
    ['link', { rel: 'preconnect', href: 'https://fonts.gstatic.com', crossorigin: '' }],
    [
      'link',
      {
        rel: 'stylesheet',
        href: 'https://fonts.googleapis.com/css2?family=Geist:wght@400..700&family=Geist+Mono:wght@400..600&display=swap',
      },
    ],
    ['link', { rel: 'icon', type: 'image/svg+xml', href: '/pc-mark.svg' }],
    ['link', { rel: 'icon', type: 'image/png', sizes: '32x32', href: '/favicon-32x32.png' }],
    ['link', { rel: 'icon', type: 'image/png', sizes: '16x16', href: '/favicon-16x16.png' }],
    ['link', { rel: 'apple-touch-icon', sizes: '180x180', href: '/apple-touch-icon.png' }],
    ['meta', { property: 'og:title', content: 'Power Components — Laravel Data UI Ecosystem' }],
    [
      'meta',
      {
        property: 'og:description',
        content:
          'Headless data grids with Turbine, full-featured Livewire tables with PowerGrid, and surgical DOM updates with Partials.',
      },
    ],
    ['meta', { name: 'theme-color', content: '#f69e08' }],
    ['meta', { name: 'author', content: '@luanfreitasdev and @dansysanalyst' }],
  ],
  markdown: {
    toc: { level: [2] },
    anchor: { level: [1, 2, 3, 4] },
    config(md) {
      md.core.ruler.after('inline', 'inline-code-v-pre', (state) => {
        for (const token of state.tokens) {
          if (token.type !== 'inline' || !token.children) continue
          for (const child of token.children) {
            if (child.type === 'code_inline' && child.content.includes('{{')) {
              child.attrSet('v-pre', '')
            }
          }
        }
      })

      const fence = md.renderer.rules.fence
      if (!fence) return

      md.renderer.rules.fence = (...args) => {
        const token = args[0][args[1]]
        const title = token.info.match(/\[([^\]]*)\]/)?.[1]?.trim() ?? ''
        const showFile = Boolean(
          title && ((title.includes('/') && !/\s/.test(title)) || title === 'Prompt'),
        )
        const rendered = fence(...args)
        if (!showFile) return rendered

        const needle = '<span class="lang">'
        const at = rendered.indexOf(needle)
        if (at === -1) return rendered
        const end = rendered.indexOf('</span>', at)
        if (end === -1) return rendered

        const insertAt = end + '</span>'.length
        const safe = md.utils.escapeHtml(title)
        return (
          rendered.slice(0, insertAt) +
          `<span class="vp-code-file">${safe}</span>` +
          rendered.slice(insertAt)
        )
      }
    },
  },
  appearance: true, // follow the OS, light first
  lang: 'en-US',
  themeConfig: {
    outline: [2, 3],
    siteTitle: 'Power Components',
    nav: [
      {
        text: 'Packages',
        activeMatch: '^/(powergrid|turbine|partials)/',
        // VitePress renders nav text as HTML: icon + name + hint, styled by .pc-nav-pkg in custom.css
        items: [
          { text: navPackage('<img src="/powergrid-mark.svg" alt="">', 'PowerGrid', 'Livewire 4 data tables'), link: '/powergrid/' },
          { text: navPackage('<img src="/turbine-mark.svg" alt="">', 'Turbine', 'Headless data engine'), link: '/turbine/' },
          { text: navPackage('<img src="/partials-mark.svg" alt="">', 'Partials', 'Surgical DOM updates'), link: '/partials/' },
        ],
      },
      { text: 'Architecture', link: '/how-it-fits' },
    ],
    sidebar: {
      '/powergrid/': [
        {
          text: 'PowerGrid 7.x',
          items: [{ text: 'Overview & Quickstart', link: '/powergrid/' }],
        },
        {
          text: 'Release Notes',
          collapsed: false,
          items: [
            { text: 'Release Notes', link: '/powergrid/release-notes-and-upgrade/release-notes' },
            { text: 'Upgrade Guide', link: '/powergrid/release-notes-and-upgrade/upgrade-guide' },
          ],
        },
        {
          text: 'Get Started',
          collapsed: false,
          items: [
            { text: 'Introduction', link: '/powergrid/get-started/introduction' },
            { text: '1. Install', link: '/powergrid/get-started/install' },
            { text: '2. Configure', link: '/powergrid/get-started/configure-powergrid' },
            { text: '3. Create a Table', link: '/powergrid/get-started/create-powergrid-table' },
            { text: '4. Render a Table', link: '/powergrid/get-started/rendering-a-powergrid-table' },
            { text: 'Table Builder', link: '/powergrid/get-started/table-builder' },
          ],
        },
        {
          text: 'Build with AI',
          collapsed: false,
          items: [
            { text: 'Tools & Skills', link: '/powergrid/build-with-ai/tools-and-skills' },
          ],
        },
        {
          text: 'Table Structure',
          collapsed: false,
          items: [
            { text: 'DataSource', link: '/powergrid/table-structure/datasource' },
            { text: 'Columns', link: '/powergrid/table-structure/columns' },
            { text: 'Rows', link: '/powergrid/table-structure/rows' },
            { text: 'Detail Row', link: '/powergrid/table-structure/detail-row' },
            { text: 'Row Grouping', link: '/powergrid/table-structure/row-grouping' },
            { text: 'Header & Footer', link: '/powergrid/table-structure/header-and-footer' },
            { text: 'Filters', link: '/powergrid/table-structure/filters' },
            { text: 'Filter Builder', link: '/powergrid/table-structure/filter-builder' },
            { text: 'Tabs', link: '/powergrid/table-structure/tabs' },
            { text: 'Pagination', link: '/powergrid/table-structure/pagination' },
            { text: 'Conditional Rules', link: '/powergrid/table-structure/conditional-rules' },
            { text: 'Row Buttons', link: '/powergrid/table-structure/row-buttons' },
            { text: 'Bulk Actions', link: '/powergrid/table-structure/bulk-actions' },
          ],
        },
        {
          text: 'Data Management',
          collapsed: false,
          items: [
            { text: 'Formatting Data', link: '/powergrid/data-management/formatting-data' },
            { text: 'Searching Data', link: '/powergrid/data-management/searching-data' },
            { text: 'Sorting Data', link: '/powergrid/data-management/sorting-data' },
            { text: 'Editing Data', link: '/powergrid/data-management/editing-data' },
            { text: 'Inline Editing', link: '/powergrid/data-management/inline-editing' },
            { text: 'Validating Data', link: '/powergrid/data-management/validating-data' },
            { text: 'Summarizing Data', link: '/powergrid/data-management/summarizing-data' },
            { text: 'Exporting Data', link: '/powergrid/data-management/exporting-data' },
            { text: 'Empty Data State', link: '/powergrid/data-management/empty-data-state' },
          ],
        },
        {
          text: 'PowerGrid Lite',
          collapsed: false,
          items: [
            { text: 'Blade Components', link: '/powergrid/powergrid-lite/blade-components' },
          ],
        },
        {
          text: 'Reference',
          collapsed: false,
          items: [
            { text: 'Configuration Options', link: '/powergrid/configuration-options' },
            { text: 'Create Tables', link: '/powergrid/create' },
            { text: 'Render Tables', link: '/powergrid/render' },
            { text: 'Lifecycle Hooks', link: '/powergrid/lifecycle-hooks' },
            { text: 'Internationalization', link: '/powergrid/internationalization' },
            { text: 'Artisan Commands', link: '/powergrid/artisan-commands' },
            { text: 'Testing Tables', link: '/powergrid/testing-tables' },
          ],
        },
        {
          text: 'Performance & Look',
          collapsed: false,
          items: [
            { text: 'Table Reference Name', link: '/powergrid/performance-and-look/table-reference-name' },
            { text: 'Buttons', link: '/powergrid/performance-and-look/buttons' },
            { text: 'Query String', link: '/powergrid/performance-and-look/query-string' },
            { text: 'Persist State', link: '/powergrid/performance-and-look/persist-state' },
            { text: 'Cache', link: '/powergrid/performance-and-look/cache' },
            { text: 'Events', link: '/powergrid/performance-and-look/events' },
            { text: 'UI Theme Override', link: '/powergrid/performance-and-look/ui-theme-override' },
            { text: 'Responsive Layout', link: '/powergrid/performance-and-look/responsive-layout' },
            { text: 'Auto-Refresh', link: '/powergrid/performance-and-look/auto-refresh' },
            { text: 'Defer Loading', link: '/powergrid/performance-and-look/defer-loading' },
          ],
        },
        {
          text: 'Extending',
          collapsed: false,
          items: [
            { text: 'Partials & Hot Zones', link: '/powergrid/extending/partials-and-hot-zones' },
            { text: 'Plugin System', link: '/powergrid/extending/plugin-system' },
            { text: 'Custom Theme', link: '/powergrid/extending/custom-theme' },
            { text: 'Portable Grid Definitions', link: '/powergrid/extending/portable-grid-definitions' },
          ],
        },
        {
          text: 'Community & Support',
          collapsed: true,
          items: [
            { text: 'Troubleshooting', link: '/powergrid/community-and-support/troubleshooting' },
            { text: 'Support', link: '/powergrid/community-and-support/support' },
            { text: 'Community', link: '/powergrid/community-and-support/community' },
          ],
        },
        {
          text: 'Older versions',
          collapsed: true,
          items: [
            { text: 'PowerGrid 6.x', link: 'https://github.com/Power-Components/powergrid-doc/tree/6.x/docs' },
            { text: 'PowerGrid 5.x', link: 'https://github.com/Power-Components/powergrid-doc/tree/5.x/docs' },
          ],
        },
        { text: 'Ecosystem', items: [{ text: 'How the Stack Fits', link: '/how-it-fits' }] },
      ],
      '/turbine/': [
        {
          text: 'Turbine',
          items: [
            { text: 'Overview & Quickstart', link: '/turbine/' },
            { text: 'Portable Grid Definitions', link: '/turbine/portable-grid-definitions' },
            { text: 'Request & Response Envelope', link: '/turbine/request-and-response' },
            { text: 'Datasources & Columns', link: '/turbine/datasources' },
            { text: 'Filters & Power Search', link: '/turbine/filters-and-power-search' },
            { text: 'Actions & Conditional Rules', link: '/turbine/actions-and-rules' },
            { text: 'Exports, Persistence & Low-Level API', link: '/turbine/exports-and-persistence' },
          ],
        },
        { text: 'Ecosystem', items: [{ text: 'How the Stack Fits', link: '/how-it-fits' }] },
      ],
      '/partials/': [
        {
          text: 'Partials',
          items: [
            { text: 'Overview & Quickstart', link: '/partials/' },
            { text: 'Views & Fragments', link: '/partials/views-and-fragments' },
            { text: 'Rendering Partials', link: '/partials/rendering-partials' },
            { text: 'Ignoring Elements', link: '/partials/ignoring-elements' },
          ],
        },
        { text: 'Ecosystem', items: [{ text: 'How the Stack Fits', link: '/how-it-fits' }] },
      ],
    },
    socialLinks: [
      { icon: 'github', link: 'https://github.com/Power-Components' },
    ],
    footer: {
      message: 'MIT Licensed · Created by Luan Freitas and @DanSysAnalyst',
    },
    editLink: {
      pattern: 'https://github.com/Power-Components/powercomponents.dev/edit/main/docs/:path',
      text: 'Edit this page on GitHub',
    },
    search: {
      provider: 'local',
    },
  },
  sitemap: {
    hostname: 'https://powercomponents.dev',
  },
})
