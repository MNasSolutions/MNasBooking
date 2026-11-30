const { verify, json, supabase } = require("./_auth");
module.exports = async (req, res) => {
  if (req.method !== "PATCH") return json(res, 405, { error: "Method not allowed." });
  if (!verify(req)) return json(res, 401, { error: "Please sign in again." });
  const { id, status } = req.body || {};
  if (!Number.isInteger(Number(id)) || !["Pending", "Confirmed", "Completed", "Cancelled"].includes(status)) {
    return json(res, 400, { error: "Invalid booking ID or status." });
  }
  try {
    const rows = await supabase("bookings?id=eq." + encodeURIComponent(id) + "&select=id,status", {
      method: "PATCH",
      headers: { Prefer: "return=representation" },
      body: JSON.stringify({ status })
    });
    if (!rows || !rows.length) return json(res, 404, { error: "Booking not found." });
    return json(res, 200, { ok: true, booking: rows[0] });
  } catch (error) {
    return json(res, 500, { error: error.message || "Could not update booking." });
  }
};