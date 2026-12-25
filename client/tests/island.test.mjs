import assert from 'node:assert/strict'
import test from 'node:test'
import { h } from 'vue'
import { renderToString } from 'vue/server-renderer'
import { createIslandRoot } from '../src/island.ts'

const modules = { PodloveAssetValidation: () => h('span', 'validation') }

test('unrecognized markup never becomes an application root', () => {
  assert.equal(createIslandRoot([{ localName: 'span' }], modules), null)
  assert.equal(createIslandRoot([], modules), null)
})

test('only registered components render, without page attributes or content', async () => {
  const marker = {
    localName: 'podlove-asset-validation',
    attributes: { title: 'untrusted' },
    innerHTML: '{{ 1 + 2 }}',
  }
  const root = createIslandRoot([marker, { localName: 'span' }, marker], modules)
  const html = await renderToString(h(root))
  assert.equal(html.replace(/<!--.*?-->/g, ''), '<span>validation</span><span>validation</span>')
})
