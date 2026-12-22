const clean = (words) => [...new Set((words || []).map((w) => String(w).trim()).filter(Boolean))];

/**
 * Meilisearch's synonyms only work in one direction, so a group of equal words is stored as an entry for each word.
 * Joins those entries back together, so that each group can be edited as a single row.
 */
export const synonymsToRows = (synonyms) => {
	const entries = Object.entries(synonyms || {}).map(([word, others]) => [word, clean(others)]);
	const lookup = new Map(entries);
	const used = new Set();
	const rows = [];

	entries.forEach(([word, others]) => {
		if (used.has(word)) return;

		const group = clean([word, ...others]);
		const isMutual =
			group.length > 1 &&
			group.every((member) => {
				const linked = lookup.get(member);
				return (
					linked &&
					!used.has(member) &&
					!linked.includes(member) &&
					linked.length === group.length - 1 &&
					linked.every((w) => group.includes(w))
				);
			});

		if (isMutual) group.forEach((member) => used.add(member));
		rows.push({ word, synonyms: others, mutual: isMutual });
	});

	return rows;
};

export const rowsToSynonyms = (rows) => {
	const result = new Map();
	const add = (word, others) => {
		result.set(word, clean([...(result.get(word) || []), ...others.filter((w) => w !== word)]));
	};

	rows.forEach((row) => {
		const word = String(row.word || "").trim();
		const others = clean(row.synonyms).filter((w) => w !== word);
		if (!word || !others.length) return;

		const group = [word, ...others];
		if (row.mutual) group.forEach((member) => add(member, group));
		else add(word, others);
	});

	return Object.fromEntries(result);
};
