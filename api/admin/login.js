const crypto = require("crypto");
const { issueCookie, setCookie, json } = require("./_auth");
function equal(a, b) {
  const x = Buffer.from(String(a));
  const y = Buffer.from(String(b));
  return x.length === y.length && crypto.timingSafeEqual(x, y);
}
module.exports = async (req, res) => {
  if (req.method !== "POST") return json(res, 405, { error: "Method not allowed." });
  const { email = "", password = "" } = req.body || {};
  const adminEmail = (process.env.ADMIN_EMAIL || "").trim().toLowerCase();
  const adminPassword = process.env.ADMIN_PASSWORD || "";
  if (!process.env.ADMIN_SESSION_SECRET || !adminEmail || !adminPassword) {
    return json(res, 503, { error: "Admin login is not configured. Add ADMIN_EMAIL, ADMIN_PASSWORD and ADMIN_SESSION_SECRET in Vercel." });
  }
  if (!equal(String(email).trim().toLowerCase(), adminEmail) || !equal(String(password), adminPassword)) {
    return json(res, 401, { error: "Email or password is incorrect." });
  }
  setCookie(res, issueCookie(adminEmail));
  return json(res, 200, { ok: true, email: adminEmail });
};
