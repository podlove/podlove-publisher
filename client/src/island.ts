import { h, type Component } from 'vue'

// Only direct child tag names select components. Never compile page markup
// or forward attributes, text, or slots from the surrounding document.
export function createIslandRoot(children: HTMLCollection, modules: Record<string, Component>) {
  const registry = new Map(
    Object.entries(modules).map(([name, component]) => [
      name.replace(/([a-z])([A-Z])/g, '$1-$2').toLowerCase(),
      component,
    ])
  )
  const components = Array.from(children, child => registry.get(child.localName)).filter(
    (component): component is Component => component !== undefined
  )
  if (!components.length) return null

  return {
    render: () => components.map(component => h(component)),
  }
}
