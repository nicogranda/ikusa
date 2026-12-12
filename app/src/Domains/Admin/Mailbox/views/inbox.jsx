import React, { useState as state, useEffect } from "react";
import { createRoot } from "react-dom/client";
import {
  Inbox,
  Send,
  ShieldAlert,
  Trash2,
  FileText,
  Users,
  Mail,
  Search,
  SquarePen,
  Star,
  Reply,
  Sparkles,
  ArrowLeft,
  RefreshCw,
  Megaphone,
  X,
  UserPlus,
  ArrowRight,
  ChevronLeft,
  ChevronRight,
  Menu,
} from "lucide-react";
import brand from "./brand.html";
import "./inbox.css";
const demo = !window.csrf,
  folders = [
    "Inbox",
    "Conocidos",
    "Destacados",
    "Enviados",
    "Borradores",
    "Spam",
    "Papelera",
    "Contactos",
    "Email Marketing",
  ],
  icons = [
    Inbox,
    Users,
    Star,
    Send,
    FileText,
    ShieldAlert,
    Trash2,
    Users,
    Megaphone,
  ];
const samples = [
  [
    "Marina López",
    "Propuesta de identidad visual",
    "Hola Nicolás,\n\nNos ha gustado mucho la segunda propuesta. ¿Podrías enviarnos una versión con el logo sobre fondo oscuro y otra para redes sociales?\n\nMuchas gracias,\nMarina",
    "10:42",
  ],
  [
    "Diego Vidal",
    "Presupuesto para tienda online",
    "Hola, ¿podemos agendar una primera reunión?",
    "09:35",
  ],
  [
    "Estudio Norte",
    "Materiales de la campaña",
    "Te confirmamos que ya están listas las fotos.",
    "Ayer",
  ],
  [
    "Elena Ortiz",
    "Revisión del sitio web",
    "Me gustaría revisar los últimos cambios contigo.",
    "Ayer",
  ],
  [
    "Carlos Ríos",
    "Informe de posicionamiento",
    "Gracias por los datos de noviembre.",
    "10 dic",
  ],
  [
    "Laura Gil",
    "Calendario de contenidos",
    "¿Qué día empezamos la campaña?",
    "9 dic",
  ],
  ["Ofertas", "Premio especial", "Ejemplo de correo no deseado.", "8 dic"],
].map(([name, subject, body, time], id) => ({
  name,
  subject,
  body,
  time,
  id: id + 1,
  email: "demo" + id + "@example.com",
  folder: id === 6 ? 5 : 0,
  unread: id < 2,
  star: id === 0 || id === 3,
}));
let db = {
  rows: samples,
  contacts: ["demo0@example.com", "demo2@example.com"],
  subs: ["demo2@example.com"],
};
const safe = (s) =>
  s
    .replaceAll("&", "&amp;")
    .replaceAll("<", "&lt;")
    .replaceAll(">", "&gt;")
    .replaceAll("\n", "<br>");
function App() {
  const [data, set] = state(
      demo
        ? { ...db, rows: samples.slice(0, 6) }
        : { rows: [], contacts: [], subs: [] },
    ),
    [f, F] = state(0),
    [m, M] = state(null),
    [edit, E] = state(null),
    [q, Q] = state(""),
    [page, P] = state(0),
    [msg, N] = state(""),
    [busy, B] = state(false),
    [menu, U] = state(false),
    [preview, V] = state(false);
  async function api(action, p = {}) {
    if (!demo) {
      const res = await fetch("inbox.php", {
        method: "POST",
        headers: { "X-CSRF": window.csrf },
        body: JSON.stringify({ action, f, page, ...p }),
      });
      const r = await res.json();
      if (!res.ok && !r.error)
        throw Error("Sesión no válida. Vuelve a entrar.");
      if (r.error) throw Error(r.error);
      return r;
    }
    if (action === "ai")
      return {
        body: "Hola Marina,\n\n¿En qué formatos necesitas las versiones para redes sociales?",
      };
    let row = db.rows.find((x) => x.id === p.id);
    if (action === "read") {
      row.unread = false;
      return row;
    }
    if (action === "star") row.star = !row.star;
    if (action === "move") row.folder = p.target;
    if (action === "contact")
      db.contacts = [...new Set([...db.contacts, p.email])];
    if (action === "draft" || action === "send") {
      db.rows = db.rows.filter((x) => x.id !== p.draft);
      db.rows.unshift({
        ...p,
        id: Date.now(),
        folder: action === "draft" ? 4 : 3,
        time: "Ahora",
        name: p.email,
      });
    }
    return {
      ...db,
      rows: db.rows.filter((x) =>
        f === 1
          ? x.folder === 0 && db.contacts.includes(x.email)
          : f === 2
            ? x.folder === 0 && x.star
            : x.folder === f,
      ),
    };
  }
  async function run(fn) {
    if (busy) return;
    B(true);
    N("");
    try {
      await fn();
    } catch (e) {
      N(e.message);
    } finally {
      B(false);
    }
  }
  async function load() {
    set(await api("list"));
  }
  useEffect(() => {
    M(null);
    set((d) => ({ ...d, rows: [] }));
    run(load);
  }, [f, page]);
  function go(i) {
    if (busy) return;
    F(i);
    P(0);
    Q("");
    U(false);
  }
  function replyTo(ai) {
    const original = m;
    run(async () => {
      if (ai) N("Preparando respuesta…");
      const body = ai
        ? (await api("ai", { id: original.id, reply: original.reply })).body
        : "";
      N("");
      compose({
        email: original.email,
        subject: "Re: " + original.subject.replace(/^re:\s*/i, ""),
        reply: original.reply,
        body,
      });
    });
  }
  function compose(obj = {}) {
    V(false);
    E({ email: "", subject: "", body: "", ...obj });
  }
  function act(action, p, notice = "") {
    run(async () => {
      const result = await api(action, p);
      if (action === "move") M(null);
      if (action === "star") M({ ...m, star: !m.star });
      E(null);
      N(result.warning || notice);
      await load();
    });
  }
  const rows = data.rows.filter((x) =>
    (x.name + " " + x.subject + " " + x.email)
      .toLowerCase()
      .includes(q.toLowerCase()),
  );
  const avatar = (x) => (
    <b
      className="avatar"
      style={{
        background: ["#f9ddea", "#dedffc", "#d2f3eb", "#ffebcb"][x.id % 4],
      }}
    >
      {(x.name || x.email)
        .split(" ")
        .map((w) => w[0])
        .join("")
        .slice(0, 2)
        .toUpperCase()}
    </b>
  );
  const field = (key, label, type = "text") => (
    <input
      required
      type={type}
      placeholder={label}
      aria-label={label}
      value={edit[key]}
      onChange={(e) => E({ ...edit, [key]: e.target.value })}
    />
  );
  const html =
    edit &&
    (edit.campaign
      ? edit.body + "<p>Cancelar suscripción · enlace individual al enviar</p>"
      : brand.replace("{{message}}", () => safe(edit.body)));
  return (
    <div className="shell">
      <aside className={menu ? "open" : ""}>
        <h1>
          ikusa<i>.</i> <small>MAIL</small>
        </h1>
        <button disabled={busy} className="primary" onClick={() => compose()}>
          <SquarePen /> Redactar
        </button>
        {folders.map((name, i) => {
          let Icon = icons[i];
          return (
            <React.Fragment key={name}>
              {[0, 7].includes(i) && <h5>{i ? "GESTIÓN" : "BUZÓN"}</h5>}
              <button
                disabled={busy}
                className={f === i ? "on" : ""}
                onClick={() => go(i)}
              >
                <Icon />
                {name}
              </button>
            </React.Fragment>
          );
        })}
        <footer>
          <a style={{ color: "white" }} href="https://ikusa.net/webmail">
            Webmail
          </a>
          <br />
          <br />
          Nicolás Granda
          <br />
          <small>contact@ikusa.net</small>
        </footer>
      </aside>
      <main>
        <header>
          <button className="mobile" onClick={() => U(!menu)}>
            <Menu />
          </button>
          <strong>{folders[f]}</strong>
          <span className="grow" />
          {demo && <em>Demo · datos ficticios</em>}
          <button title="Actualizar" onClick={() => run(load)}>
            <RefreshCw />
          </button>
        </header>
        {msg && !edit && <p role="status">{msg}</p>}
        {busy && <progress />}
        {f === 7 ? (
          <section>
            <h2>Contactos</h2>
            <form
              onSubmit={(e) => {
                e.preventDefault();
                act("contact", { email: e.target.address.value });
              }}
            >
              <input
                name="address"
                required
                type="email"
                placeholder="Dirección de correo"
              />
              <button className="primary">Añadir contacto</button>
            </form>
            {data.contacts.map((email) => (
              <button key={email} onClick={() => compose({ email })}>
                <Mail />
                {email} {data.subs.includes(email) && "· Suscrito"}
              </button>
            ))}
          </section>
        ) : f === 8 ? (
          <section>
            <Megaphone />
            <h2>Campañas de correo</h2>
            <p>
              {data.subs.length} suscriptores activos. Solo recibirán campañas
              quienes hayan dado su consentimiento.
            </p>
            <button
              className="primary"
              onClick={() => compose({ campaign: true })}
            >
              Crear campaña HTML <ArrowRight />
            </button>
          </section>
        ) : (
          <div className={"panes " + (m ? "reading" : "")}>
            <article>
              <label>
                <Search />
                <input
                  placeholder="Buscar en esta página"
                  value={q}
                  onChange={(e) => Q(e.target.value)}
                />
              </label>
              {rows.map((x) => (
                <button
                  className={"row " + (x.id === m?.id ? "sel" : "")}
                  key={x.id}
                  onClick={() =>
                    run(async () => {
                      if (f === 4) return compose({ ...x, draft: x.id });
                      let item = await api("read", { id: x.id });
                      M({ ...x, ...item });
                      set({
                        ...data,
                        rows: data.rows.map((y) =>
                          y.id === x.id ? { ...y, unread: false } : y,
                        ),
                      });
                    })
                  }
                >
                  {avatar(x)}
                  <div className="grow">
                    <div className="line">
                      <b>{x.name || x.email}</b>
                      <small>{x.time}</small>
                    </div>
                    <div className="line">
                      <span>{x.subject || "(Sin asunto)"}</span>
                      {!!x.star && <Star fill="#f3ae29" color="#f3ae29" />}
                      {!!x.unread && <i />}
                    </div>
                  </div>
                </button>
              ))}
              {!rows.length && !busy && <p>Sin mensajes en esta vista</p>}
              <div className="pager">
                <button disabled={busy || !page} onClick={() => P(page - 1)}>
                  <ChevronLeft />
                </button>
                {page + 1}
                <button
                  disabled={busy || !data.more}
                  onClick={() => P(page + 1)}
                >
                  <ChevronRight />
                </button>
              </div>
            </article>
            <section>
              {m ? (
                <>
                  <div className="tools">
                    <button className="back" onClick={() => M(null)}>
                      <ArrowLeft />
                    </button>
                    {[0, 1, 2].includes(f) && (
                      <button
                        title="Destacar"
                        onClick={() => act("star", { id: m.id })}
                      >
                        <Star fill={m.star ? "#ffbf35" : "none"} />
                      </button>
                    )}
                    {!data.contacts.includes(m.email) && (
                      <button
                        title="Añadir a contactos"
                        onClick={() => act("contact", { email: m.email })}
                      >
                        <UserPlus />
                      </button>
                    )}
                    <span className="grow" />
                    {f !== 3 && (
                      <button
                        title={f >= 5 ? "Recuperar" : "Marcar como spam"}
                        onClick={() =>
                          act("move", { id: m.id, target: f >= 5 ? 0 : 5 })
                        }
                      >
                        {f >= 5 ? <Inbox /> : <ShieldAlert />}
                      </button>
                    )}
                    {f !== 6 && (
                      <button
                        title="Papelera"
                        onClick={() => act("move", { id: m.id, target: 6 })}
                      >
                        <Trash2 />
                      </button>
                    )}
                  </div>
                  <h2>{m.subject}</h2>
                  <div className="sender">
                    {avatar(m)}
                    <div>
                      {m.name}
                      <br />
                      <small>{m.email}</small>
                    </div>
                  </div>
                  <pre>{m.body}</pre>
                  <div className="tools">
                    <button
                      disabled={busy}
                      className="primary"
                      onClick={() => replyTo(false)}
                    >
                      <Reply />
                      Responder
                    </button>
                    {[0, 1, 2].includes(f) && (
                      <button
                        disabled={busy}
                        style={{ border: "1px solid #ccc" }}
                        title="Envía el asunto y el texto de este correo a OpenAI para preparar un borrador"
                        onClick={() => replyTo(true)}
                      >
                        <Sparkles />
                        Responder con IA
                      </button>
                    )}
                  </div>
                </>
              ) : (
                <center>
                  <Mail size={38} />
                  <h3>Selecciona un mensaje</h3>
                </center>
              )}
            </section>
          </div>
        )}
      </main>
      {edit && (
        <div className="shade">
          <form
            className="modal"
            onSubmit={(e) => {
              e.preventDefault();
              if (edit.campaign && !preview) return V(true);
              if (
                confirm(
                  (demo ? "Simular envío a " : "Enviar a ") +
                    (edit.campaign
                      ? data.subs.length + " suscriptores"
                      : edit.email) +
                    "?",
                )
              )
                act(
                  edit.campaign ? "queue" : "send",
                  edit,
                  demo
                    ? "Simulación completada. No se envió ningún correo."
                    : edit.campaign
                      ? "Campaña en cola"
                      : "Correo aceptado por SMTP",
                );
            }}
          >
            <header>
              <strong>
                {edit.campaign
                  ? "Email Marketing"
                  : edit.subject.startsWith("Re:")
                    ? "Responder"
                    : "Nuevo correo"}
              </strong>
              <span className="grow" />
              <button type="button" disabled={busy} onClick={() => E(null)}>
                <X />
              </button>
            </header>
            <small>De · contact@ikusa.net</small>
            {edit.campaign ? (
              <p>
                Para {data.subs.length} suscriptores activos · incluye baja
                individual
              </p>
            ) : (
              field("email", "Para", "email")
            )}
            {field("subject", "Asunto")}
            {preview ? (
              <iframe
                sandbox=""
                title="Vista previa"
                srcDoc={
                  "<meta http-equiv=\"Content-Security-Policy\" content=\"default-src 'none'; style-src 'unsafe-inline'; img-src https://ikusa.net data:\">" +
                  html
                }
              />
            ) : (
              <textarea
                required
                placeholder={
                  edit.campaign
                    ? "Pega aquí el HTML de la campaña"
                    : "Escribe tu mensaje…"
                }
                value={edit.body}
                onChange={(e) => E({ ...edit, body: e.target.value })}
              />
            )}
            {msg && <small>{msg}</small>}
            <div className="tools">
              <button type="button" onClick={() => V(!preview)}>
                {preview ? "Editar" : "Vista previa"}
              </button>
              <span className="grow" />
              {!edit.campaign && (
                <button
                  type="button"
                  disabled={busy || !edit.email}
                  onClick={() => act("draft", edit, "Borrador guardado")}
                >
                  Guardar borrador
                </button>
              )}
              <button
                className="primary"
                disabled={
                  busy ||
                  !edit.body.trim() ||
                  (edit.campaign && !data.subs.length)
                }
              >
                <Send />
                {edit.campaign ? (preview ? "Encolar" : "Revisar") : "Enviar"}
              </button>
            </div>
          </form>
        </div>
      )}
    </div>
  );
}
createRoot(document.getElementById("root")).render(<App />);
