package com.em.pbb.ui.components

import android.graphics.Bitmap
import android.graphics.Canvas as AndroidCanvas
import android.graphics.Paint
import android.view.MotionEvent
import androidx.compose.foundation.Canvas
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.runtime.*
import androidx.compose.ui.ExperimentalComposeUiApi
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.Path
import androidx.compose.ui.graphics.StrokeCap
import androidx.compose.ui.graphics.StrokeJoin
import androidx.compose.ui.graphics.asAndroidPath
import androidx.compose.ui.graphics.drawscope.Stroke
import androidx.compose.ui.input.pointer.pointerInteropFilter
import androidx.compose.ui.unit.dp

/**
 * Renders the drawn [path] to a [Bitmap] of the given [width] x [height].
 * Returns null if the path is empty.
 */
fun signatureToBitmap(path: Path, width: Int = 800, height: Int = 400): Bitmap? {
    if (path.isEmpty) return null
    // 1. Buat Bitmap baru dengan Config.ARGB_8888
    val bitmap = Bitmap.createBitmap(width, height, Bitmap.Config.ARGB_8888)
    val canvas = AndroidCanvas(bitmap)
    
    // 2. Gunakan Canvas(bitmap).drawColor(Color.WHITE) sebelum menggambar stroke
    canvas.drawColor(android.graphics.Color.WHITE)
    
    val paint = Paint().apply {
        color = android.graphics.Color.BLACK
        strokeWidth = 10f // Lebih tebal agar jelas di PDF
        style = Paint.Style.STROKE
        strokeCap = Paint.Cap.ROUND
        strokeJoin = Paint.Join.ROUND
        isAntiAlias = true
    }
    
    // Hitung bounding box path untuk auto-centering/scaling jika diperlukan
    // Untuk saat ini kita gambar langsung, namun pastikan stroke terlihat
    canvas.drawPath(path.asAndroidPath(), paint)
    
    return bitmap
}

@OptIn(ExperimentalComposeUiApi::class)
@Composable
fun SignaturePad(
    pathState: MutableState<Path> = remember { mutableStateOf(Path()) },
    onDraw: (Path) -> Unit = {},
    modifier: Modifier = Modifier
) {
    val path = pathState.value
    val drawTrigger = remember { mutableStateOf(0) }

    Box(
        modifier = modifier
            .fillMaxWidth()
            .height(180.dp)
            .clip(RoundedCornerShape(16.dp))
            .background(Color(0xFFF8FAFC))
            .pointerInteropFilter { event ->
                when (event.action) {
                    MotionEvent.ACTION_DOWN -> {
                        path.moveTo(event.x, event.y)
                    }
                    MotionEvent.ACTION_MOVE -> {
                        path.lineTo(event.x, event.y)
                        drawTrigger.value++
                    }
                    MotionEvent.ACTION_UP -> {
                        onDraw(path)
                    }
                }
                true
            }
    ) {
        Canvas(modifier = Modifier.fillMaxSize()) {
            drawTrigger.value // Force redraw
            drawPath(
                path = path,
                color = Color(0xFF0F172A),
                style = Stroke(width = 6f, cap = StrokeCap.Round, join = StrokeJoin.Round)
            )
        }
    }
}
