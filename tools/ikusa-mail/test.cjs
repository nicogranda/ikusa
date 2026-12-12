const { chromium } = require("playwright"),
  fs = require("fs"),
  parser = require("php-parser"),
  assert = require("assert");
for (const dir of ["../../app/src/Domains/Admin/Mailbox"])
  for (const file of fs
    .readdirSync(dir, { recursive: true })
    .filter((x) => x.endsWith(".php")))
    new parser.Engine({ parser: { version: "8.3" } }).parseCode(
      fs.readFileSync(dir + "/" + file, "utf8"),
    );
(async () => {
  const browser = await chromium.launch({
    executablePath: process.env.CHROME || "/usr/bin/chromium",
    args: ["--no-sandbox"],
  });
  try {
    for (const width of [1340, 390]) {
      let p = await browser.newPage({ viewport: { width, height: 820 } });
      p.setDefaultTimeout(2500);
      p.on("pageerror", console.error);
      p.on("dialog", (d) => d.accept());
      await p.route("https://**", (r) => r.abort());
      await p.goto("file://" + require("path").resolve("../IKUSA.html"));
      const click = (s) => p.getByText(s, { exact: true }).first().click(),
        go = async (s) => {
          if (width < 700) await p.locator(".mobile").click();
          await click(s);
        };
      await click("Marina López");
      await p.getByText("Responder",{exact:true}).waitFor();
      assert(
        await p.evaluate(
          () => document.documentElement.scrollWidth <= innerWidth,
        ),
      );
      if (width > 700) await p.screenshot({ path: "../IKUSA.png" });
      await click("Responder con IA");
      assert(
        (await p.locator("textarea").inputValue()).includes("Hola Marina"),
      );
      assert.equal(
        await p.locator('[aria-label="Para"]').inputValue(),
        "demo0@example.com",
      );
      await p.locator("form.modal header button").click();
      await click("Responder");
      await p.fill("textarea", "Hola Marina");
      await click("Vista previa");
      await p.frameLocator("iframe").getByText("Hola Marina").waitFor();
      await click("Guardar borrador");
      await go("Borradores");
      await click("demo0@example.com");
      await click("Enviar");
      await go("Enviados");
      await click("demo0@example.com");
      await p.locator("pre").getByText("Hola Marina").waitFor();
      await go("Spam");
      await click("Ofertas");
      await go("Conocidos");
      await click("Estudio Norte");
      await go("Email Marketing");
      await click("Crear campaña HTML");
      await p.fill("[placeholder=Asunto]", "Test");
      await p.fill("textarea", "<b>Prueba</b>");
      await click("Revisar");
      await click("Encolar");
      await p.getByText(/Simulación completada/).waitFor();
      console.log(width, "OK");
    }
  } finally {
    await browser.close();
  }
})();
