const { clearCookie, json } = require("./_auth");
module.exports = (req, res) => {
  if (req.method !== "POST") return json(res, 405, { error: "Method not allowed." });
  clearCookie(res);
  return json(res, 200, { ok: true });
};