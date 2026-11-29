const { verify, json } = require("./_auth");
module.exports = (req, res) => {
  if (req.method !== "GET") return json(res, 405, { error: "Method not allowed." });
  const session = verify(req);
  return session ? json(res, 200, { authenticated: true, email: session.email }) : json(res, 401, { authenticated: false });
};