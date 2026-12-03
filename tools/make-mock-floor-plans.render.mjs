import { readFileSync, readdirSync } from 'node:fs';
export default async function run(page) {
  const dir = '/tmp/plans/out';
  const files = readdirSync(dir).filter(f => f.endsWith('.svg'));
  const done = [];
  await page.setViewportSize({ width: 1560, height: 1120 });
  for (const f of files) {
    const svg = readFileSync(`${dir}/${f}`, 'utf8');
    await page.setContent(
      `<style>html,body{margin:0;padding:0}svg{display:block;width:1560px;height:1120px}</style>${svg}`,
      { waitUntil: 'load' }
    );
    await page.waitForTimeout(150);
    const out = `${dir}/${f.replace('.svg', '.png')}`;
    await page.screenshot({ path: out, clip: { x: 0, y: 0, width: 1560, height: 1120 } });
    done.push(out);
  }
  return done;
}
