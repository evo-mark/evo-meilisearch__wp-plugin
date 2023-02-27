export const mediumDateTime = (d) => {
	d = d instanceof Date ? d : new Date(d);

	if (!d.valueOf()) return "N/A";

	return d.toLocaleString(undefined, {
		dateStyle: "medium",
		timeStyle: "short",
	});
};
