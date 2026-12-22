const STANDARD = [
	"title",
	"categories",
	"tags",
	"excerpt",
	"content",
	"author",
	"type",
	"slug",
	"thumbnail",
	"pl",
	"created_at",
	"updated_at",
];

/** The fields that people are likely to search for, most important first */
export const recommendedSearchable = (options) => [
	"title",
	"categories",
	"tags",
	...(options.taxonomies || []).map((t) => `taxonomies.${t}`),
	"excerpt",
	...(options.custom_fields || []).map((f) => `fields.${f}`),
	"content",
];

/**
 * Every attribute that can be chosen, including ones added to documents by code and ones that are already in use
 */
export const availableAttributes = (options, documents = [], inUse = []) => {
	const fromDocuments = documents
		.flatMap((document) => Object.keys(document))
		.filter((key) => !["id", "fields", "taxonomies"].includes(key));

	return [
		...new Set([
			...STANDARD,
			...recommendedSearchable(options),
			...fromDocuments,
			...inUse.filter((attribute) => typeof attribute === "string" && attribute !== "*"),
		]),
	];
};
