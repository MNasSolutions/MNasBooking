const routes = {
  account: require("../lib/admin/account"),
  passkeys: require("../lib/admin/passkeys"),
  accounts: require("../lib/admin/accounts"),
  data: require("../lib/admin/data"),
  "delete-booking": require("../lib/admin/delete-booking"),
  "delete-message": require("../lib/admin/delete-message"),
  login: require("../lib/admin/login"),
  logout: require("../lib/admin/logout"),
  services: require("../lib/admin/services"),
  session: require("../lib/admin/session"),
  "site-content": require("../lib/admin/site-content"),
  products: require("../lib/admin/products"),
  "update-booking": require("../lib/admin/update-booking"),
  "update-message": require("../lib/admin/update-message"),
  "read-message": require("../lib/admin/read-message"),
  "reply-message": require("../lib/admin/reply-message")
};
module.exports = async (req, res) => {
  const route = String(req.query?.route || "").split("/")[0];
  const handler = routes[route];
  if (!handler) return res.status(404).json({ error: "Admin API route not found." });
  return handler(req, res);
};
