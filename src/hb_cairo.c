#include "runtime.h"

#ifdef PHPHB_HAVE_HB_CAIRO
#include <hb-cairo.h>
#include "../stubs/hb_cairo_arginfo.h"

extern zend_class_entry *phphb_ce_hb_buffer_t;

/* The address an in-out address parameter holds; null is NULL. */
static void *phphb_ref_address(zval *ref)
{
	zval *value = ref;

	ZVAL_DEREF(value);

	return Z_TYPE_P(value) == IS_NULL ? NULL : (void *) (uintptr_t) zval_get_long(value);
}

static bool phphb_ref_is_null(zval *ref)
{
	zval *value = ref;

	ZVAL_DEREF(value);

	return Z_TYPE_P(value) == IS_NULL;
}

static zend_long phphb_ref_long(zval *ref)
{
	zval *value = ref;

	ZVAL_DEREF(value);

	return zval_get_long(value);
}

/* The number of clusters HarfBuzz counts in the buffer: one, and one more at each change. */
static unsigned int phphb_cluster_count(const hb_glyph_info_t *infos, unsigned int length)
{
	unsigned int count = length ? 1 : 0;

	for (unsigned int i = 1; i < length; i++) {
		if (infos[i].cluster != infos[i - 1].cluster) {
			count++;
		}
	}

	return count;
}

ZEND_FUNCTION(hb_cairo_glyphs_from_buffer)
{
	zval *buffer, *glyphs_ref, *num_glyphs_ref, *clusters_ref, *num_clusters_ref, *cluster_flags_ref;
	bool utf8_clusters;
	double x_scale_factor, y_scale_factor, x, y;
	zend_string *utf8 = NULL;
	zend_long utf8_len;
	hb_buffer_t *b;

	ZEND_PARSE_PARAMETERS_START(13, 13)
		Z_PARAM_OBJECT_OF_CLASS(buffer, phphb_ce_hb_buffer_t)
		Z_PARAM_BOOL(utf8_clusters)
		Z_PARAM_DOUBLE(x_scale_factor)
		Z_PARAM_DOUBLE(y_scale_factor)
		Z_PARAM_DOUBLE(x)
		Z_PARAM_DOUBLE(y)
		Z_PARAM_STR_OR_NULL(utf8)
		Z_PARAM_LONG(utf8_len)
		Z_PARAM_ZVAL(glyphs_ref)
		Z_PARAM_ZVAL(num_glyphs_ref)
		Z_PARAM_ZVAL(clusters_ref)
		Z_PARAM_ZVAL(num_clusters_ref)
		Z_PARAM_ZVAL(cluster_flags_ref)
	ZEND_PARSE_PARAMETERS_END();

	b = phphb_live_ptr(buffer, 1);
	if (EG(exception)) {
		RETURN_THROWS();
	}

	cairo_glyph_t *glyphs = phphb_ref_address(glyphs_ref);
	unsigned int num_glyphs = (unsigned int) phphb_ref_long(num_glyphs_ref);
	bool want_clusters = !phphb_ref_is_null(clusters_ref);
	cairo_text_cluster_t *clusters = phphb_ref_address(clusters_ref);
	unsigned int num_clusters = phphb_ref_is_null(num_clusters_ref) ? 0 : (unsigned int) phphb_ref_long(num_clusters_ref);
	cairo_text_cluster_flags_t cluster_flags = 0;

	/* HarfBuzz writes into the array it is given when it holds the buffer's length plus one, and fills the
	 * clusters only with the text given; NULL in either place, or a NULL count or flags, is written through. */
	unsigned int length = hb_buffer_get_length(b);
	const hb_glyph_info_t *infos = hb_buffer_get_glyph_infos(b, NULL);
	bool fills_clusters = want_clusters && utf8 != NULL;
	bool writes_null = (glyphs == NULL && num_glyphs >= length + 1)
		|| (fills_clusters && (phphb_ref_is_null(num_clusters_ref) || phphb_ref_is_null(cluster_flags_ref)))
		|| (fills_clusters && clusters == NULL && length > 0 && num_clusters >= phphb_cluster_count(infos, length));
	if (!PHPHB_PROBE_OFF("harfbuzz-cairo-null-array") && writes_null) {
		zend_argument_value_error(9, "and the cluster arguments must not lead HarfBuzz to write through NULL: an address of 0 needs a count too small for the buffer, and clusters need a count and flags"); /* binding:harfbuzz-cairo-null-array */
		RETURN_THROWS();
	}

	/* Filling clusters, HarfBuzz asserts that they rise in the order it reads the glyphs: backward for a
	 * right-to-left buffer. A HarfBuzz built with assertions, as Debian's and Ubuntu's are, aborts. */
	bool backward = HB_DIRECTION_IS_BACKWARD(hb_buffer_get_direction(b));
	if (fills_clusters && length > 1) {
		bool out_of_order = false;

		for (unsigned int i = 1; i < length; i++) {
			unsigned int earlier = backward ? infos[i].cluster : infos[i - 1].cluster;
			unsigned int later = backward ? infos[i - 1].cluster : infos[i].cluster;
			out_of_order = out_of_order || later < earlier;
		}
		if (!PHPHB_PROBE_OFF("harfbuzz-cairo-cluster-order") && out_of_order) {
			zend_argument_value_error(1, "must hold clusters that rise in reading order to fill clusters"); /* binding:harfbuzz-cairo-cluster-order */
			RETURN_THROWS();
		}
	}

	hb_cairo_glyphs_from_buffer(b, utf8_clusters, x_scale_factor, y_scale_factor, x, y,
		utf8 ? ZSTR_VAL(utf8) : NULL, (int) utf8_len,
		&glyphs, &num_glyphs,
		want_clusters ? &clusters : NULL,
		phphb_ref_is_null(num_clusters_ref) ? NULL : &num_clusters,
		phphb_ref_is_null(cluster_flags_ref) ? NULL : &cluster_flags);

	ZEND_TRY_ASSIGN_REF_LONG(glyphs_ref, (zend_long) (uintptr_t) glyphs);
	ZEND_TRY_ASSIGN_REF_LONG(num_glyphs_ref, (zend_long) num_glyphs);
	if (want_clusters) {
		ZEND_TRY_ASSIGN_REF_LONG(clusters_ref, (zend_long) (uintptr_t) clusters);
	}
	if (!phphb_ref_is_null(num_clusters_ref)) {
		ZEND_TRY_ASSIGN_REF_LONG(num_clusters_ref, (zend_long) num_clusters);
	}
	if (!phphb_ref_is_null(cluster_flags_ref)) {
		ZEND_TRY_ASSIGN_REF_LONG(cluster_flags_ref, (zend_long) cluster_flags);
	}
}
#endif

void phphb_register_hb_cairo(int module_number)
{
	(void) module_number;
#ifdef PHPHB_HAVE_HB_CAIRO
	zend_register_functions(NULL, ext_functions, NULL, MODULE_PERSISTENT);
#endif
}
