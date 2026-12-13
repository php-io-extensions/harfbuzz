/* This is a generated file, edit the .stub.php file instead.
 * Stub hash: 0f44bd989abd2aed04bcabc479aa51179f1133b7 */

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_hb_cairo_glyphs_from_buffer, 0, 13, IS_VOID, 0)
	ZEND_ARG_OBJ_INFO(0, buffer, hb_buffer_t, 0)
	ZEND_ARG_TYPE_INFO(0, utf8_clusters, _IS_BOOL, 0)
	ZEND_ARG_TYPE_INFO(0, x_scale_factor, IS_DOUBLE, 0)
	ZEND_ARG_TYPE_INFO(0, y_scale_factor, IS_DOUBLE, 0)
	ZEND_ARG_TYPE_INFO(0, x, IS_DOUBLE, 0)
	ZEND_ARG_TYPE_INFO(0, y, IS_DOUBLE, 0)
	ZEND_ARG_TYPE_INFO(0, utf8, IS_STRING, 1)
	ZEND_ARG_TYPE_INFO(0, utf8_len, IS_LONG, 0)
	ZEND_ARG_TYPE_INFO(1, glyphs, IS_LONG, 0)
	ZEND_ARG_TYPE_INFO(1, num_glyphs, IS_LONG, 0)
	ZEND_ARG_TYPE_INFO(1, clusters, IS_LONG, 1)
	ZEND_ARG_TYPE_INFO(1, num_clusters, IS_LONG, 1)
	ZEND_ARG_TYPE_INFO(1, cluster_flags, IS_LONG, 1)
ZEND_END_ARG_INFO()

ZEND_FUNCTION(hb_cairo_glyphs_from_buffer);

static const zend_function_entry ext_functions[] = {
	ZEND_FE(hb_cairo_glyphs_from_buffer, arginfo_hb_cairo_glyphs_from_buffer)
	ZEND_FE_END
};
