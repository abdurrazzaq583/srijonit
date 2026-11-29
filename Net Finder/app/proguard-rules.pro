# ---------------------------------------------------------------------------
# Net Finder — R8 / ProGuard rules (release build)
#
# The app has no reflection-based serialization (it uses the built-in org.json
# API), so only the few entry points that Android instantiates by name from
# resources need to be kept. Everything else can be shrunk and obfuscated.
# ---------------------------------------------------------------------------

# Keep source file / line info for readable Play Console crash reports
# (mapping.txt is uploaded to Play for de-obfuscation).
-keepattributes SourceFile,LineNumberTable
-renamesourcefileattribute SourceFile

# Keep annotations, signatures and inner-class metadata used by AndroidX.
-keepattributes *Annotation*, Signature, InnerClasses, EnclosingMethod

# --- Custom views inflated by name from XML layouts ------------------------
# LayoutInflater looks these classes up via reflection, so R8 must not rename
# or remove them. The generic rule below covers every View subclass (including
# CircularGaugeView, SpeedometerView, SparklineView and PingGraphView) and the
# (Context, AttributeSet) constructors that the inflater calls.
-keep public class * extends android.view.View {
    public <init>(android.content.Context);
    public <init>(android.content.Context, android.util.AttributeSet);
    public <init>(android.content.Context, android.util.AttributeSet, int);
    public void set*(...);
}

# Keep custom attribute (declare-styleable) support for the custom views.
-keepclasseswithmembers class * {
    public <init>(android.content.Context, android.util.AttributeSet);
}
-keepclasseswithmembers class * {
    public <init>(android.content.Context, android.util.AttributeSet, int);
}

# --- ViewBinding ------------------------------------------------------------
# Generated binding classes are accessed directly from Kotlin, but keep them
# intact so resource-layout changes never break the release build.
-keep class com.netfinder.app.databinding.** { *; }

# --- App components referenced from AndroidManifest (belt & braces) ---------
# (R8 keeps manifest components automatically; listed here for clarity/safety.)
-keep class com.netfinder.app.NetFinderApp { *; }
-keep class com.netfinder.app.ui.MainActivity { *; }
-keep class com.netfinder.app.vpn.NetVpnService { *; }

# --- Kotlin / coroutines ----------------------------------------------------
-keepclassmembers class kotlinx.coroutines.** {
    volatile <fields>;
}
-dontwarn kotlinx.coroutines.**

# --- AndroidX lifecycle / fragment view models ------------------------------
-keepclassmembers class * extends androidx.lifecycle.ViewModel {
    <init>(...);
}
-keepclassmembers class * extends androidx.fragment.app.Fragment {
    <init>(...);
}

# --- Parcelable (defensive; used if models gain @Parcelize) -----------------
-keepclassmembers class * implements android.os.Parcelable {
    public static final ** CREATOR;
}

# --- Keep enum values (used by some AndroidX helpers) -----------------------
-keepclassmembers enum * {
    public static **[] values();
    public static ** valueOf(java.lang.String);
}
