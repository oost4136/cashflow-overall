# Add project specific ProGuard rules here.

# Keep API/serialization models used by Retrofit + kotlinx.serialization.
-keep class com.cashflow.circle.data.api.** { *; }
-keepclassmembers @kotlinx.serialization.Serializable class ** {
    *** Companion;
    kotlinx.serialization.KSerializer serializer(...);
}
-keepclasseswithmembers class ** {
    kotlinx.serialization.KSerializer serializer(...);
}

# Retrofit/Kotlin metadata used by reflection.
-keepattributes Signature,RuntimeVisibleAnnotations,RuntimeVisibleParameterAnnotations,AnnotationDefault,InnerClasses,EnclosingMethod
-keep,allowobfuscation interface retrofit2.http.**

# Keep Firebase Messaging service referenced from manifest.
-keep class com.cashflow.circle.data.push.CashFlowMessagingService { *; }
