import DefaultTheme from 'vitepress/theme'
import Layout from './Layout.vue'
import ColumnPreview from './components/ColumnPreview.vue'
import DataManagementPreview from './components/DataManagementPreview.vue'
import DetailRowPreview from './components/DetailRowPreview.vue'
import EnvelopeExplorer from './components/EnvelopeExplorer.vue'
import FilterSqlPreview from './components/FilterSqlPreview.vue'
import LandingPage from './components/LandingPage.vue'
import PartialsDiffPreview from './components/PartialsDiffPreview.vue'
import TablePreview from './components/TablePreview.vue'
import TableBuilder from './components/TableBuilder.vue'
import TableStructurePreview from './components/TableStructurePreview.vue'
import TurbineFlow from './components/TurbineFlow.vue'
import './custom.css'

export default {
  extends: DefaultTheme,
  Layout,
  enhanceApp({ app }) {
    app.component('ColumnPreview', ColumnPreview)
    app.component('DataManagementPreview', DataManagementPreview)
    app.component('DetailRowPreview', DetailRowPreview)
    app.component('EnvelopeExplorer', EnvelopeExplorer)
    app.component('FilterSqlPreview', FilterSqlPreview)
    app.component('LandingPage', LandingPage)
    app.component('PartialsDiffPreview', PartialsDiffPreview)
    app.component('TablePreview', TablePreview)
    app.component('TableBuilder', TableBuilder)
    app.component('TableStructurePreview', TableStructurePreview)
    app.component('TurbineFlow', TurbineFlow)
  },
}
