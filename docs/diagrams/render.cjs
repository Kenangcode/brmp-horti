const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');

const root = process.cwd();
const diagrams = [
  { source: 'docs/diagrams/alur-sistem-admin.mmd', output: 'docs/diagrams/alur-sistem-admin' },
  { source: 'docs/diagrams/alur-data-esp32.mmd', output: 'docs/diagrams/alur-data-esp32' },
];

(async () => {
  const browser = await chromium.launch();

  for (const diagram of diagrams) {
    const source = fs.readFileSync(path.join(root, diagram.source), 'utf8');
    const page = await browser.newPage({
      viewport: { width: 1700, height: 2200 },
      deviceScaleFactor: 2,
    });

    await page.setContent(`<!doctype html>
<html>
<head>
<meta charset="utf-8">
<style>
  body { margin: 0; padding: 40px; background: #ffffff; font-family: Arial, sans-serif; }
  #out { display: inline-block; }
  #out svg { max-width: none !important; height: auto; }
</style>
</head>
<body>
<div id="out"></div>
<script src="https://cdn.jsdelivr.net/npm/mermaid@11/dist/mermaid.min.js"></script>
<script>
  window.renderDiagram = async (src) => {
    mermaid.initialize({
      startOnLoad: false,
      theme: 'base',
      securityLevel: 'loose',
      htmlLabels: false,
      fontFamily: 'Arial, sans-serif',
      themeVariables: {
        primaryColor: '#F8FAFC',
        primaryTextColor: '#1F2937',
        primaryBorderColor: '#153987',
        lineColor: '#475569',
        secondaryColor: '#EEF4FF',
        tertiaryColor: '#FFFFFF',
        fontSize: '16px'
      },
      flowchart: {
        curve: 'basis',
        htmlLabels: false,
        useMaxWidth: false,
        nodeSpacing: 45,
        rankSpacing: 60
      },
      sequence: {
        useMaxWidth: false,
        wrap: false,
        actorMargin: 70,
        messageMargin: 45
      }
    });
    const { svg } = await mermaid.render('diagram-' + Date.now(), src);
    document.getElementById('out').innerHTML = svg;

    const svgEl = document.querySelector('#out svg');
    if (svgEl && svgEl.viewBox && svgEl.viewBox.baseVal.width) {
      svgEl.setAttribute('width', svgEl.viewBox.baseVal.width);
      svgEl.setAttribute('height', svgEl.viewBox.baseVal.height);
      svgEl.style.maxWidth = 'none';
    }

    return true;
  };
</script>
</body>
</html>`);

    await page.waitForFunction(() => window.mermaid && window.renderDiagram);
    await page.evaluate(() => document.fonts.ready);
    await page.evaluate((src) => window.renderDiagram(src), source);
    await page.waitForTimeout(1200);

    const svgMarkup = await page.$eval('#out svg', (svg) => {
      svg.setAttribute('xmlns', 'http://www.w3.org/2000/svg');
      return svg.outerHTML;
    });

    fs.writeFileSync(path.join(root, `${diagram.output}.svg`), svgMarkup, 'utf8');
    await page.locator('#out').screenshot({ path: path.join(root, `${diagram.output}.png`) });
    await page.close();

    console.log('rendered:', diagram.output);
  }

  await browser.close();
})();